<?php

declare(strict_types=1);

namespace App\Tests\ByNamespace\Filtering\RequestsHandling;

use App\Filtering\RequestsHandling\FilterChoices;
use App\Filtering\Special;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;
use Veelkoov\Debris\Exception\MissingKeyException;
use Veelkoov\Debris\Sets\StringSet;

#[Small]
class FilterChoicesTest extends TestCase
{
    public function testExtracting(): void
    {
        $subject = new FilterChoices(StringSet::of('aaa', 'bbb', Special::UNKNOWN->getValueForFilter()), Special::UNKNOWN, Special::OTHER);

        self::assertEquals(['aaa', 'bbb'], $subject->common->getValuesArray());
        self::assertTrue($subject->hasSpecial(Special::UNKNOWN));
        self::assertFalse($subject->hasSpecial(Special::OTHER));

        try {
            $subject->hasSpecial(Special::INCLUDE_HIDDEN);
        } catch (MissingKeyException) {
            // Expected
        }
    }
}
