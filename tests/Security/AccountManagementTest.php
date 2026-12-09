<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\Role;
use App\Tests\TestUtils\Cases\FuzzrakeWebTestCase;
use App\Tests\TestUtils\Cases\Traits\MessageBusTrait;
use Composer\Pcre\Regex;
use LogicException;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;

class AccountManagementTest extends FuzzrakeWebTestCase
{
    use MessageBusTrait;

    public function testSuccessfulAccountCreationEmailVerificationAndLoggingIn(): void
    {
        $testingEmail = 'testing@example.com';
        $testingPassword = 'abcdefghijk';

        // Sanity check: the user does not exist in the DB yet
        self::assertNull($this->retrieveTheUserFromDB($testingEmail));

        // Given that we are logged out
        self::checkThatTheUserIsLoggedOut();

        // We go through registration
        self::$client->request('GET', '/register');
        self::assertResponseStatusCodeIs(200);
        self::submitValidForm('Register', [
            'registration_form[email]' => $testingEmail,
            'registration_form[newPassword][first]' => $testingPassword,
            'registration_form[newPassword][second]' => $testingPassword,
            $this->getCaptchaFieldName('right') => 'right',
        ]);

        self::assertFlashShown('success', 'Confirmation email has been sent. Please check your inbox and SPAM folders in a few minutes.');

        // Verify the user actually got created in the DB
        $createdUser = $this->retrieveTheUserFromDB($testingEmail);
        self::assertInstanceOf(User::class, $createdUser, 'User should have been created in the DB.');

        // The created user has no roles, which also means the email is not verified
        self::assertUserRolesAre($createdUser, 'none');

        // After registering we are still logged out
        self::checkThatTheUserIsLoggedOut();

        // We should have received an email
        $verifyEmailUrl = $this->assertVerificationEmailSentGetUrl();

        // Emulate "clicking" the email link
        self::$client->request('GET', $verifyEmailUrl);

        // We are still logged out even after confirming the email
        self::checkThatTheUserIsLoggedOut();

        // TODO: What message do we see?

        // Refresh user data after verifying
        self::getEM()->clear();
        $createdUser = $this->retrieveTheUserFromDB($testingEmail);
        self::assertNotNull($createdUser);

        // The created user is now verified
        self::assertUserRolesAre($createdUser, 'verifiedCreator');

        self::$client->request('GET', '/login');
        self::submitValidForm('Sign in', [
            '_username' => $testingEmail,
            '_password' => $testingPassword,
        ]);

        self::checkThatTheUserIsLoggedIn(email: $testingEmail);

        // TODO: Assure the email is verified or creator interface is available?
    }

    public function testFailedLoginAttempt(): void
    {
        // TODO
    }

    public function testRegisteringSameEmailDifferentCase(): void
    {
        // TODO
    }

    private function checkThatTheUserIsLoggedOut(): void
    {
        self::$client->request('GET', '/user/main');

        try {
            self::$client->followRedirect();
        } catch (LogicException $exception) {
            self::fail("Should have been redirected to the login page. $exception");
        }

        self::assertSelectorTextSame('h1', 'Sign in');
    }

    private static function checkThatTheUserIsLoggedIn(string $email): void
    {
        self::$client->request('GET', '/user/main');

        self::assertSelectorTextSame('h1', $email);
    }

    private function retrieveTheUserFromDB(string $email): ?User
    {
        return self::getContainerService(UserRepository::class)->findOneBy(['email' => $email]);
    }

    /**
     * @param 'none'|'verifiedCreator' $expectedRoles
     */
    private static function assertUserRolesAre(User $user, string $expectedRoles): void
    {
        self::assertSame(match ($expectedRoles) {
            'none' => [],
            'verifiedCreator' => [Role::CREATOR->value, Role::VERIFIED->value],
        }, $user->getRoles());
    }

    private function assertVerificationEmailSentGetUrl(): string
    {
        self::assertQueuedEmailCount(1);
        $email = self::getMailerMessage(0);
        self::assertInstanceOf(TemplatedEmail::class, $email);
        $text = $email->getTextBody();
        self::assertIsString($text);
        $match = Regex::match('#^[^\n ]+verify-email[^\n ]+$#m', $text);
        self::assertTrue($match->matched);
        $verifyEmailUrl = $match->matches[0];
        self::assertIsString($verifyEmailUrl);

        return $verifyEmailUrl;
    }
}
