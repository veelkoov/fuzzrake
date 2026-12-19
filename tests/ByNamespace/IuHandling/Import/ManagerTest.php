<?php

declare(strict_types=1);

namespace App\Tests\ByNamespace\IuHandling\Import;

use App\IuHandling\Exception\ManagerConfigError;
use App\IuHandling\Import\Manager;
use App\Tests\TestUtils\UserCreator;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

#[Small]
class ManagerTest extends TestCase
{
    /** @throws ManagerConfigError */
    public function testBehaviorWithoutTrailingNewline(): void
    {
        $manager = new Manager('// Test comment without trailing \n');
        self::assertFalse($manager->isAccepted());

        $manager = new Manager('accept');
        self::assertTrue($manager->isAccepted());
    }

    /** @throws ManagerConfigError */
    public function testDetectingDelimiter(): void
    {
        $manager = new Manager('set NAME |abcdef|');
        $manager->correctCreator($creator = UserCreator::get());

        self::assertSame('abcdef', $creator->getName());

        $manager = new Manager('set NAME |fedcba|');
        $manager->correctCreator($creator = UserCreator::get());

        self::assertSame('fedcba', $creator->getName());
    }

    /** @throws ManagerConfigError */
    public function testAcceptCommand(): void
    {
        $manager = new Manager('accept');

        self::assertTrue($manager->isAccepted());
    }

    /** @throws ManagerConfigError */
    public function testClearCommand(): void
    {
        $manager = new Manager('clear NOTES');

        $creator = UserCreator::get()->setNotes('will be removed');

        self::assertSame('will be removed', $creator->getNotes());
        $manager->correctCreator($creator);
        self::assertSame('', $creator->getNotes());
    }

    /** @throws ManagerConfigError */
    public function testSetCommand(): void
    {
        $manager = new Manager('set NOTES "will be added"');

        $creator = UserCreator::get();

        self::assertSame('', $creator->getNotes());
        $manager->correctCreator($creator);
        self::assertSame('will be added', $creator->getNotes());
    }

    public function testInvalidCommand(): void
    {
        try {
            new Manager("set NOTES 'asdf'\npancakes\naccept");

            self::fail();
        } catch (ManagerConfigError $exception) {
            self::assertSame("Unknown command: 'pancakes'", $exception->getMessage());
        }
    }

    public function testHandlingInvalidFieldName(): void
    {
        try {
            new Manager("set NOTE 'blargh'");

            self::fail();
        } catch (ManagerConfigError $exception) {
            self::assertSame("Unknown field: 'NOTE'", $exception->getMessage());
        }
    }
}
