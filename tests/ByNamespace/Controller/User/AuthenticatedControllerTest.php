<?php

declare(strict_types=1);

namespace App\Tests\ByNamespace\Controller\User;

use App\Tests\TestUtils\Cases\FuzzrakeWebTestCase;
use App\Tests\TestUtils\UserCreator;
use PHPUnit\Framework\Attributes\Medium;
use Symfony\Component\Mime\RawMessage;

#[Medium]
class AuthenticatedControllerTest extends FuzzrakeWebTestCase
{
    public function testSendingSupportRequest(): void
    {
        $userEmail = 'creator@example.com';
        $creatorId = 'TEST123';
        $messageContents = 'The test message contents';

        $creator = UserCreator::get(true, $userEmail)->setCreatorId($creatorId);
        self::persistAndFlush($creator);
        self::clearCache();

        self::loginUser($creator->getUser());
        self::$client->request('GET', '/user/main');
        self::submitValidForm('Send message', [
            'message[contents]' => $messageContents,
        ]);

        self::assertFlashShown('success', 'Your message has been sent. Please make sure to check your SPAM if you don\'t receive a response in the next days.');
        self::assertQueuedEmailCount(1);
        $email = self::getMailerMessage(0);
        self::assertInstanceOf(RawMessage::class, $email);
        self::assertEmailHeaderSame($email, 'Reply-to', $userEmail);
        self::assertEmailTextBodyContains($email, $messageContents);
        self::assertEmailTextBodyContains($email, "/c/$creatorId");
    }
}
