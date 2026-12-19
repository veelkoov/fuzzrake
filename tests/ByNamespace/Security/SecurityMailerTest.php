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

        self::assertNotNull($email);
        self::assertEmailAddressContains($email, 'To', 'old-email@example.com');
        self::assertEmailTextBodyContains($email, '/contact');
        self::assertEmailTextBodyContains($email, 'If you did not want that change or in case of any issues please contact the site administration:');
    }

    public function testSendRegistrationConfirmationEmail(): void
    {
        $signatureComponents = new VerifyEmailSignatureComponents(UtcClock::now(), 'https://example.com', UtcClock::time());
        self::$subject->sendRegistrationConfirmationEmail(self::$user, $signatureComponents);

        self::assertQueuedEmailCount(1);
        $email = self::getMailerMessage(0);

        self::assertNotNull($email);
        self::assertEmailAddressContains($email, 'To', 'email@example.com');
        self::assertEmailTextBodyContains($email, '/contact');
        self::assertEmailTextBodyContains($email, 'Please confirm your email address by clicking the following link:');
    }

    public function testSendRegistrationEmailExistsAlready(): void
    {
        self::$subject->sendRegistrationEmailExistsAlready(self::$user);

        self::assertQueuedEmailCount(1);
        $email = self::getMailerMessage(0);

        self::assertNotNull($email);
        self::assertEmailAddressContains($email, 'To', 'email@example.com');
        self::assertEmailTextBodyContains($email, '/contact');
        self::assertEmailTextBodyContains($email, 'Account registration for this email has been requested, however this email is already registered');
    }

    public function testSendPasswordResetLink(): void
    {
        $resetToken = new ResetPasswordToken('resetPasswordToken', UtcClock::now(), UtcClock::time());
        self::$subject->sendPasswordResetLink(self::$user, $resetToken);

        self::assertQueuedEmailCount(1);
        $email = self::getMailerMessage(0);

        self::assertNotNull($email);
        self::assertEmailAddressContains($email, 'To', 'email@example.com');
        self::assertEmailTextBodyContains($email, '/contact');
        self::assertEmailTextBodyContains($email, 'To reset your password, please visit the following link:');
    }

    public function testSendPasswordResetEmailNotRegisteredMessage(): void
    {
        self::$subject->sendPasswordResetEmailNotRegisteredMessage('email@example.com');

        self::assertQueuedEmailCount(1);
        $email = self::getMailerMessage(0);

        self::assertNotNull($email);
        self::assertEmailAddressContains($email, 'To', 'email@example.com');
        self::assertEmailTextBodyContains($email, '/contact');
        self::assertEmailTextBodyContains($email, 'A password reset has been requested, however this email is not registered');
    }
}
