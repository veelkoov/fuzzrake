<?php

declare(strict_types=1);

namespace App\Tests\TestUtils\Cases\Traits;

use App\Entity\Creator as CreatorE;
use App\Entity\Submission;
use App\Entity\User;
use App\IuHandling\SubmissionService;
use App\Repository\SubmissionRepository;
use App\Service\DataService;
use App\Service\EmailService;
use App\Tracking\Data\AnalysisInput;
use App\Utils\Creator\SmartAccessDecorator as Creator;
use App\Utils\DateTime\UtcClock;
use App\Utils\Exceptions\UnbelievableRuntimeException;
use App\Utils\Web\Snapshots\Snapshot;
use App\Utils\Web\Snapshots\SnapshotMetadata;
use App\Utils\Web\Url\FreeUrl;
use Psr\Log\LoggerInterface;
use ReflectionClass;
use ReflectionException;
use Veelkoov\Debris\Maps\StringToInt;

trait MocksTrait
{
    protected function getPersistedCreatorMock(): Creator
    {
        try {
            $idReflectionProperty = new ReflectionClass(CreatorE::class)->getProperty('id');
        } catch (ReflectionException $exception) {
            throw new UnbelievableRuntimeException($exception);
        }

        $result = new Creator();
        $idReflectionProperty->setValue($result->entity, 1);

        return $result;
    }

    /**
     * @param list<string> $formerly
     */
    protected static function getAnalysisInput(
        string $creatorId = 'TEST001',
        string $name = '',
        array $formerly = [],
        string $contents = '',
        string $url = 'https://example.com/',
    ): AnalysisInput {
        $urlObj = new FreeUrl($url, $creatorId);
        $snapshot = self::getSnapshot($contents, $url, $creatorId);
        $creator = new Creator()->setCreatorId($creatorId)->setName($name)->setFormerly($formerly);

        return new AnalysisInput($urlObj, $snapshot, $creator);
    }

    protected static function getSnapshot(
        string $contents = '',
        string $url = 'https://example.com/',
        string $creatorId = 'TEST001',
    ): Snapshot {
        return new Snapshot($contents, new SnapshotMetadata($url, $creatorId, UtcClock::now(), 200, [], []));
    }

    protected function getEntityForSubmission(User $user, Creator $submissionData, bool $isUpdate): Submission
    {
        static $mockedService = null;

        $mockedService ??= new SubmissionService(
            self::createStub(SubmissionRepository::class),
            self::createStub(EmailService::class),
            self::createStub(LoggerInterface::class),
        );

        // @phpstan-ignore method.nonObject,return.type (false-positive)
        return $mockedService->getEntityForSubmission($user, $submissionData, $isUpdate);
    }

    /** @param array<string, int> $countDistinctInActiveCreatorsHaving */
    protected function getDataServiceStub(int $countAllCreators = 1, int $countActiveCreators = 1,
        array $countDistinctInActiveCreatorsHaving = ['A state' => 1]): DataService
    {
        $result = self::createStub(DataService::class);
        $result->method('countAllCreators')->willReturn($countAllCreators);
        $result->method('countActiveCreators')->willReturn($countActiveCreators);
        $result->method('countDistinctInActiveCreatorsHaving')->willReturn(new StringToInt($countDistinctInActiveCreatorsHaving));

        return $result;
    }
}
