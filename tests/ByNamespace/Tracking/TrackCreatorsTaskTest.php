<?php

declare(strict_types=1);

namespace App\Tests\ByNamespace\Tracking;

use App\Entity\Creator as CreatorE;
use App\Entity\CreatorUrl;
use App\Tests\TestUtils\Cases\FuzzrakeKernelTestCase;
use App\Tests\TestUtils\Cases\Traits\MessageBusTrait;
use App\Tests\TestUtils\UserCreator;
use App\Tracking\CreatorTracker;
use App\Tracking\TrackCreatorsTask;
use App\Utils\Creator\SmartAccessDecorator as Creator;
use App\ValueObject\Messages\InitiateTrackingV1;
use App\ValueObject\Messages\TrackCreatorsV1;
use PHPUnit\Framework\Attributes\Medium;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;
use Veelkoov\Debris\Vecs\IntVec;

#[Medium]
class TrackCreatorsTaskTest extends FuzzrakeKernelTestCase
{
    use MessageBusTrait;

    /**
     * @throws Throwable
     */
    public function testInitiatingTracking(): void
    {
        $creator1 = UserCreator::get()->setCreatorId('TEST001')->setCommissionsUrls(['creator1_A']);
        $creator2 = UserCreator::get()->setCreatorId('TEST002')->setCommissionsUrls(['creator2_A', 'creator2_B']);
        $creator3 = UserCreator::get()->setCreatorId('TEST003')->setWebsiteUrl('creator3_A');
        $creator4 = UserCreator::get()->setCreatorId('TEST004')->setWebsiteUrl('creator4_A')->setCommissionsUrls(['creator4_B']);

        self::persistAndFlush($creator1, $creator2, $creator3, $creator4);

        $expectedIds = [$creator1->getId(), $creator2->getId(), $creator4->getId()];

        $messageBusMock = $this->createMock(MessageBusInterface::class);
        $messageBusMock->expects(self::once())->method('dispatch')
            ->willReturnCallback(function (TrackCreatorsV1 $message) use ($expectedIds): Envelope {
                self::assertCount(3, $message->idsOfCreators);
                self::assertSameItems($expectedIds, $message->idsOfCreators);

                return new Envelope($message);
            });

        $subject = new TrackCreatorsTask(
            self::createStub(LoggerInterface::class),
            self::getEM(),
            self::getEM()->getRepository(CreatorUrl::class),
            self::getEM()->getRepository(CreatorE::class),
            $messageBusMock,
            self::createStub(CreatorTracker::class),
        );

        $subject->initiateTrackingMessageHandler(new InitiateTrackingV1());
    }

    /**
     * @throws Throwable
     */
    public function testTrackCreatorsMessageHandler(): void
    {
        $creator1 = UserCreator::get()->setCreatorId('TEST001')->setCommissionsUrls(['creator1_A']);
        $creator2 = UserCreator::get()->setCreatorId('TEST002')->setCommissionsUrls(['creator2_A']);
        $creator3 = UserCreator::get()->setCreatorId('TEST003')->setCommissionsUrls(['creator3_A']);
        $creator4 = UserCreator::get()->setCreatorId('TEST004')->setCommissionsUrls(['creator4_A']);

        self::persistAndFlush($creator1, $creator2, $creator3, $creator4);
        self::clearQueues(); // The listener creates "refresh single creator tracking" messages

        $intList = new IntVec([
            $creator1->getId() ?? 0,
            $creator2->getId() ?? 0,
            $creator3->getId() ?? 0,
            $creator4->getId() ?? 0,
        ])->unique();
        self::assertCount(4, $intList);

        // Tracker which will "fail" every second creator (by ID)
        $trackerMock = self::createMock(CreatorTracker::class);
        $trackerMock->expects($this->atLeastOnce())->method('track')->willReturnCallback(
            static fn (Creator $creator) => ($creator->getId() ?? 0) % 2 === 0);

        $subject = new TrackCreatorsTask(
            self::createStub(LoggerInterface::class),
            self::getEM(),
            self::getEM()->getRepository(CreatorUrl::class),
            self::getEM()->getRepository(CreatorE::class),
            self::getContainerService(MessageBusInterface::class),
            $trackerMock,
        );

        $subject->trackCreatorsMessageHandler(new TrackCreatorsV1($intList, TrackCreatorsTask::MAX_RETRIES, true));

        $message = self::fzrkGetQueued(TrackCreatorsV1::class)->single();
        self::clearQueues();

        self::assertCount(2, $message->idsOfCreators);
        self::assertEqualsCanonicalizing(
            $intList->filter(static fn (int $id) => 1 === $id % 2)->getValuesArray(),
            $message->idsOfCreators->getValuesArray(),
        );
        self::assertSame(0, $message->retriesLimit);
        self::assertTrue($message->refetchPages);

        $subject->trackCreatorsMessageHandler($message);

        self::assertCount(0, self::fzrkGetQueued(TrackCreatorsV1::class));
    }
}
