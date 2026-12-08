<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\Role;
use App\Security\SecurityMailer;
use App\Tests\TestUtils\Cases\FuzzrakeWebTestCase;
use App\Tests\TestUtils\Cases\Traits\MessageBusTrait;
use LogicException;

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

        // FIXME: FFFFFFFFFFFFFUUUUUUUUUUUUUUUUUUUUUUUUUUUUUUUUUU
        self::assertQueuedEmailCount(1);
        $email = self::getMailerMessage(0);

        // Verify the user actually got created in the DB
        $createdUser = $this->retrieveTheUserFromDB($testingEmail);
        self::assertInstanceOf(
            User::class,
            $createdUser,
            'User should have been created in the DB.',
        );

        // The created user has no roles, which also means the email is not verified
        self::assertUserRolesAre($createdUser, 'none');

        // After registering we are still logged out
        self::checkThatTheUserIsLoggedOut();

        //        self::assertEmailIsNotQueued($event);
        // Emulate "clicking" the email

        // The created user is now verified
        self::assertUserRolesAre($createdUser, 'verifiedCreator');

        self::$client->request('GET', '/login');
        self::submitValidForm('Sign in', [
            '_username' => $testingEmail,
            '_password' => $testingPassword,
        ]);

        self::checkThatTheUserIsLoggedIn(email: $testingEmail);

        // Assure the email is verified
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
            'verifiedCreator' => [Role::VERIFIED->value, Role::CREATOR->value],
        }, $user->getRoles());
    }
}
