<?php

declare(strict_types=1);

namespace App\Tests\TestUtils\Cases\Traits;

use App\Entity\User;
use App\Security\Role;
use App\Utils\Exceptions\UncheckedException;
use Facebook\WebDriver\Exception\WebDriverException;
use Facebook\WebDriver\WebDriverBy;
use LogicException;
use PHPUnit\Framework\Attributes\Before;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Panther\Client;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

trait UsersTrait
{
    use ContainerTrait;

    protected const string DEFAULT_TEST_PASSWORD = 'abcdef1234567890';
    protected const string DEFAULT_CREATOR_EMAIL = 'creator@example.com';

    private static ?User $adminUser;
    private static ?User $creatorUser;
    /** @var list<User> */
    private static array $reviewerUsers;

    #[Before]
    protected function resetUsers(): void
    {
        self::$adminUser = null;
        self::$creatorUser = null;
        self::$reviewerUsers = [];
    }

    protected static function haveAnAdminUser(): void
    {
        $user = new User()
            ->setEmail('administrator@example.com')
            ->addRole(Role::ADMIN)
            ->addRole(Role::VERIFIED);
        self::setDefaultPassword($user);
        self::persistAndFlush($user);

        self::$adminUser = $user;
    }

    protected static function getAdminUser(): User
    {
        return self::$adminUser ?? throw new LogicException('Admin user has not been created yet.');
    }

    protected static function haveACreatorUser(): void
    {
        $user = new User()
            ->setEmail(self::DEFAULT_CREATOR_EMAIL)
            ->addRole(Role::CREATOR)
            ->addRole(Role::VERIFIED)
            ->setContactPermit(null);
        self::setDefaultPassword($user);
        self::persistAndFlush($user);

        self::$creatorUser = $user;
    }

    protected static function getCreatorUser(): User
    {
        return self::$creatorUser ?? throw new LogicException('Creator user has not been created yet.');
    }

    protected static function haveReviewerUsers(int $count = 1): void
    {
        $users = [];

        for ($i = 0; $i < $count; ++$i) {
            $user = new User()
                ->setEmail("reviewer$i@example.com")
                ->addRole(Role::REVIEWER)
                ->addRole(Role::VERIFIED)
                ->setContactPermit(null);
            self::setDefaultPassword($user);
            $users[] = $user;
        }
        self::persistAndFlush(...$users);

        self::$reviewerUsers = $users;
    }

    protected static function getReviewerUser(int $index = 0): User
    {
        return self::$reviewerUsers[$index] ?? throw new LogicException("Reviewer user $index has not been created.");
    }

    protected static function loginAdminUser(): void
    {
        self::loginUser(self::$adminUser ?? throw new LogicException('Admin user has not been created yet.'));
    }

    protected static function loginCreatorUser(): void
    {
        self::loginUser(self::getCreatorUser());
    }

    protected static function loginReviewerUser(): void
    {
        self::loginUser(self::getReviewerUser());
    }

    protected static function loginUser(User $user): void
    {
        // There may be better ways to do this now, or in the future. For now, this just works.

        if (self::$client instanceof KernelBrowser) {
            self::$client->loginUser($user);
        } elseif (self::$client instanceof Client) {
            try {
                self::$client->get('/index.php/login');

                // If we are already logged in, logout (redirects to the login form)
                // @phpstan-ignore method.nonObject,method.nonObject (Wrong context, false-positive)
                if (1 === self::$client->getCrawler()->filter('#logout-button')->count()) {
                    // @phpstan-ignore method.nonObject (Wrong context, false-positive)
                    self::$client->findElement(WebDriverBy::id('logout-button'))->click();
                }

                self::$client->waitForVisibility('#login-button');

                self::$client->submitForm('Sign in', [
                    '_username' => $user->getEmail(),
                    '_password' => self::DEFAULT_TEST_PASSWORD,
                ]);
            } catch (WebDriverException $exception) {
                throw new UncheckedException($exception);
            }
        } else {
            throw new RuntimeException('Unsupported client: '.self::$client::class);
        }
    }

    protected static function setDefaultPassword(User $user): void
    {
        $user->setPassword(self::getContainerService(UserPasswordHasherInterface::class)
            ->hashPassword($user, self::DEFAULT_TEST_PASSWORD));
    }
}
