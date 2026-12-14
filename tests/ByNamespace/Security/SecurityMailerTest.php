<?php

declare(strict_types=1);

namespace App\Tests\ByNamespace\Security;

use App\Entity\User;
use App\Security\SecurityMailer;
use App\Tests\TestUtils\Cases\FuzzrakeKernelTestCase;
use App\Tests\TestUtils\Cases\Traits\MessageBusTrait;
use App\Utils\DateTime\UtcClock;
use Override;
use PHPUnit\Framework\Attributes\Medium;
use SymfonyCasts\Bundle\ResetPassword\Model\ResetPasswordToken;
use SymfonyCasts\Bundle\VerifyEmail\Model\VerifyEmailSignatureComponents;

#[Medium]
class SecurityMailerTest extends FuzzrakeKernelTestCase
{
    use MessageBusTrait;

    private static SecurityMailer $subject;
    private static User $user;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        self::$subject = self::getContainerService(SecurityMailer::class);
        self::$user = new User()->setEmail('email@example.com');
    }

    public function testNotifyEmailChange(): void
    {
        self::$subject->notifyEmailChange('old-email@example.com', 'new-email@example.com');

        self::assertQueuedEmailCount(1);
        $email = self::getMailerMessage(0);
        // @phpstan-ignore argument.type (count checked above)
        self::assertEmailAddressContains($email, 'To', 'old-email@example.com');
    }

    public function testSendPasswordResetLink(): void
    {
        $resetToken = new ResetPasswordToken('resetPasswordToken', UtcClock::now(), UtcClock::time());
        self::$subject->sendPasswordResetLink(self::$user, $resetToken);

        self::assertQueuedEmailCount(1);
        $email = self::getMailerMessage(0);
        // @phpstan-ignore argument.type (count checked above)
        self::assertEmailAddressContains($email, 'To', 'email@example.com');
    }

    public function testSendConfirmationEmail(): void
    {
        $signatureComponents = new VerifyEmailSignatureComponents(UtcClock::now(), 'https://example.com', UtcClock::time());
        self::$subject->sendRegistrationConfirmationEmail(self::$user, $signatureComponents);

        self::assertQueuedEmailCount(1);
        $email = self::getMailerMessage(0);
        // @phpstan-ignore argument.type (count checked above)
        self::assertEmailAddressContains($email, 'To', 'email@example.com');
    }

    public function testSendPasswordResetEmailNotRegisteredMessage(): void
    {
        self::$subject->sendPasswordResetEmailNotRegisteredMessage('email@example.com');

        self::assertQueuedEmailCount(1);
        $email = self::getMailerMessage(0);
        // @phpstan-ignore argument.type (count checked above)
        self::assertEmailAddressContains($email, 'To', 'email@example.com');
    }
}
