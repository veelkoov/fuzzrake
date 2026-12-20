<?php

declare(strict_types=1);

namespace App\Filtering\RequestsHandling;

use App\Filtering\Special;
use Veelkoov\Debris\Maps\StringToBool;
use Veelkoov\Debris\Sets\StringSet;

class SpecialItemsExtractor
{
    private readonly StringToBool $special;
    public readonly StringSet $common;

    public function __construct(StringSet $items, Special ...$allowedSpecialItems)
    {
        $specialValues = arr_map($allowedSpecialItems, static fn (Special $special) => $special->getValueForFilter());

        $this->special = StringToBool::fromKeys($specialValues,
            static fn (string $value): bool => $items->contains($value))->freeze();

        $this->common = $items->minusAll($specialValues)->freeze();
    }

    public function hasSpecial(Special $item): bool
    {
        return $this->special->get($item->getValueForFilter());
    }
}
