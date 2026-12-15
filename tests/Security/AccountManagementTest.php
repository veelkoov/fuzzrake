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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Medium;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;

#[Medium]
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
        self::assertFlashShown('success', 'An email has been sent to you. Please check your inbox and SPAM folders in a few minutes.');

        // Verify the user actually got created in the DB
        $createdUser = $this->retrieveTheUserFromDB($testingEmail);
        self::assertInstanceOf(User::class, $createdUser, 'User should have been created in the DB.');

        // The created user has no roles, which also means the email is not verified
        self::assertUserRolesAre($createdUser, 'none');

        // After registering we are still logged out
        self::checkThatTheUserIsLoggedOut();

        // We should have received an email
        self::assertQueuedEmailCount(1);
        $verifyEmailUrl = $this->assertEmailHasLinkGetUrl(0, $testingEmail,
            'Please confirm your email address by clicking the following link', 'verify-email');

        // Emulate "clicking" the email link
        self::$client->request('GET', $verifyEmailUrl);

        // We are still logged out even after confirming the email
        self::checkThatTheUserIsLoggedOut();

        // We get the verification successful message
        self::assertFlashShown('success', 'Your email address has been confirmed.');

        // Refresh user data after verifying
        self::getEM()->clear();
        $createdUser = $this->retrieveTheUserFromDB($testingEmail);
        self::assertNotNull($createdUser);

        // The created user should now be verified
        self::assertUserRolesAre($createdUser, 'verifiedCreator');

        // Check logging in
        self::$client->request('GET', '/login');
        self::submitValidForm('Sign in', [
            '_username' => $testingEmail,
            '_password' => $testingPassword,
        ]);
        self::checkThatTheUserIsLoggedInByNavigatingToUserMain(email: $testingEmail);

        // Creator interface should be available
        self::assertSelectorTextContains('a[href*=iu_form]', 'Update your studio information');
    }

    public function testFailedLoginAttemptWithRedirection(): void
    {
        self::haveACreatorUser();

        // Request area for registered creators only
        self::$client->request('GET', '/user/iu_form/start');

        // Gets redirected to the login form
        self::$client->followRedirect();
        self::assertPageUriEndsWith('/login');

        // Submit wrong login data
        self::beingOnLoginPageFailLogin(self::DEFAULT_CREATOR_EMAIL, 'oops');

        // Now submit the right password
        self::submitValidForm('Sign in', [
            // Username should be remembered in the form
            '_password' => self::DEFAULT_TEST_PASSWORD,
        ]);

        // We get redirected to the initially requested page
        self::assertPageUriEndsWith('/user/iu_form/start');
    }

    public function testRegisteringSameEmailDifferentCase(): void
    {
        $emailWrongCase = self::getDefaultCreatorEmailWrongCase();
        $differentPassword = 'a-different-password';

        self::haveACreatorUser();

        // We go through registration
        self::$client->request('GET', '/register');
        self::assertResponseStatusCodeIs(200);
        self::submitValidForm('Register', [
            'registration_form[email]' => $emailWrongCase,
            'registration_form[newPassword][first]' => $differentPassword,
            'registration_form[newPassword][second]' => $differentPassword,
            $this->getCaptchaFieldName('right') => 'right',
        ]);
        self::assertFlashShown('success', 'An email has been sent to you. Please check your inbox and SPAM folders in a few minutes.');

        // After "registering" we are obviously still logged out
        self::checkThatTheUserIsLoggedOut();

        // We should have received the right information through email
        self::assertQueuedEmailCount(1);
        self::assertEmailHasLinkGetUrl(0, self::DEFAULT_CREATOR_EMAIL,
            'registration for this email has been requested, however this email is already registered',
            '/reset-password');

        // We can log in using the DEFAULT password and the wrong-case email
        self::$client->request('GET', '/login');
        self::submitValidForm('Sign in', [
            '_username' => $emailWrongCase,
            '_password' => self::DEFAULT_TEST_PASSWORD,
        ]);

        // Should be logged in, displaying the DB-registered email
        self::checkThatTheUserIsLoggedInByNavigatingToUserMain(email: self::DEFAULT_CREATOR_EMAIL);
    }

    public function testLoggingInDifferentEmailCase(): void
    {
        $emailWrongCase = self::getDefaultCreatorEmailWrongCase();

        self::haveACreatorUser();

        // Check logging in using wrong case email
        self::$client->request('GET', '/login');
        self::submitValidForm('Sign in', [
            '_username' => $emailWrongCase,
            '_password' => self::DEFAULT_TEST_PASSWORD,
        ]);

        // Should be logged in, displaying the DB-registered email
        self::checkThatTheUserIsLoggedInByNavigatingToUserMain(email: self::DEFAULT_CREATOR_EMAIL);
    }

    public static function passwordResetDataProvider(): iterable
    {
        return [
            'Matching case' => [self::DEFAULT_CREATOR_EMAIL],
            'Different case' =>[self::getDefaultCreatorEmailWrongCase()],
        ];
    }

    #[DataProvider('passwordResetDataProvider')]
    public function testPasswordReset(string $emailUsedInform): void
    {
        self::haveACreatorUser();

        // Navigate to the password reset page
        self::$client->request('GET', '/reset-password');

        // Fill the form
        self::submitValidForm('Send password reset email', [
            'reset_password_request_form[email]' => $emailUsedInform,
            $this->getCaptchaFieldName('right') => 'right',
        ]);

        // Check for email sending confirmation message
        self::assertSelectorTextSame('h1', 'Password reset - check email');

        // Simulate clicking on the link in the email
        self::assertQueuedEmailCount(1);
        $passwordResetUrl = $this->assertEmailHasLinkGetUrl(0, self::DEFAULT_CREATOR_EMAIL,
            'To reset your password, please visit the following link', '/reset-password/reset/');
        self::$client->request('GET', $passwordResetUrl);
        self::$client->followRedirect(); // Redirection "hiding" the token in the session

        // We should have the password reset form shown
        self::assertSelectorTextSame('h1', 'Set your new password');

        // Fill the new password
        $newPassword = 'new-password-1234';
        self::submitValidForm('Set password', [
            'reset_password_form[newPassword][first]' => $newPassword,
            'reset_password_form[newPassword][second]' => $newPassword,
        ]);

        // Should have been redirected to the login page
        self::assertPageUriEndsWith('/login');

        // Confirmation should be shown
        self::assertFlashShown('success', 'Your password has been changed.');

        // Try login using the old password
        self::beingOnLoginPageFailLogin(self::DEFAULT_CREATOR_EMAIL, self::DEFAULT_TEST_PASSWORD);

        self::submitValidForm('Sign in', [
            // Username should have been remembered
            '_password' => $newPassword,
        ]);

        self::checkThatTheUserIsLoggedInByNavigatingToUserMain(self::DEFAULT_CREATOR_EMAIL);
    }

    public function testPasswordResetExistingAndWrongEmailsShowSameMessage(): void
    {
        self::haveACreatorUser();

        // Navigate to the password reset page
        self::$client->request('GET', '/reset-password');

        // Fill the form using existing email
        self::submitValidForm('Send password reset email', [
            'reset_password_request_form[email]' => self::DEFAULT_CREATOR_EMAIL,
            $this->getCaptchaFieldName('right') => 'right',
        ]);

        // Check for email sending confirmation message
        self::assertSelectorTextSame('h1', 'Password reset - check email');
        $pageTextRightEmail = self::$client->getCrawler()->text();

        // We should have gotten an email, skip returned value
        self::assertQueuedEmailCount(1);
        $this->assertEmailHasLinkGetUrl(0, self::DEFAULT_CREATOR_EMAIL,
            'To reset your password, please visit the following link', '/reset-password/reset/');

        // Navigate to the password reset page again
        self::$client->request('GET', '/reset-password');

        // Fill the form using wrong email
        $nonExistentEmail = 'this-account-does-not-exist@example.com';
        self::submitValidForm('Send password reset email', [
            'reset_password_request_form[email]' => $nonExistentEmail,
        ]);

        // Check for email sending confirmation message
        self::assertSelectorTextSame('h1', 'Password reset - check email');
        $pageTextWrongEmail = self::$client->getCrawler()->text();

        // An email informing about lack of the account should've been sent, we had two now
        self::assertQueuedEmailCount(2);
        $this->assertEmailHasLinkGetUrl(1, $nonExistentEmail,
            'A password reset has been requested, however this email is not registered', '/contact');

        // Page contents should not allow to differentiate if email is registered
        self::assertSame($pageTextRightEmail, $pageTextWrongEmail);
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

    private static function checkThatTheUserIsLoggedInByNavigatingToUserMain(string $email): void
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

    private function assertEmailHasLinkGetUrl(int $emailIndex, string $assertTo, string $assertHasSubstring, string $urlPart): string
    {
        $email = self::getMailerMessage($emailIndex);
        self::assertInstanceOf(TemplatedEmail::class, $email);

        self::assertEmailHeaderSame($email, 'To', $assertTo);

        $text = $email->getTextBody();
        self::assertIsString($text);
        self::assertStringContainsString($assertHasSubstring, $text);

        $match = Regex::match('#^[^\n ]+'.preg_quote($urlPart, '#').'[^\n ]*$#m', $text);
        self::assertTrue($match->matched);
        $verifyEmailUrl = $match->matches[0];
        self::assertIsString($verifyEmailUrl);

        return $verifyEmailUrl;
    }

    private static function beingOnLoginPageFailLogin(string $email, string $wrongPassword): void
    {
        self::$client->submitForm('Sign in', [
            '_username' => $email,
            '_password' => $wrongPassword,
        ]);
        self::$client->followRedirect();

        // We are still on the login page
        self::assertPageUriEndsWith('/login');
    }

    /** @param non-empty-string $suffix */
    private static function assertPageUriEndsWith(string $suffix): void
    {
        self::assertStringEndsWith($suffix, self::$client->getCrawler()->getUri() ?? '');
    }

    private static function getDefaultCreatorEmailWrongCase(): string
    {
        $result = strtoupper(self::DEFAULT_CREATOR_EMAIL);
        // @phpstan-ignore staticMethod.alreadyNarrowedType (Sanity check)
        self::assertNotSame(self::DEFAULT_CREATOR_EMAIL, $result, 'Sanity check failed.');

        return $result;
    }
}
