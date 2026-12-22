<?php

declare(strict_types=1);

namespace App\Filtering\FiltersData;

use App\Filtering\FiltersData\Builder\MutableSpecialItem;
use App\Filtering\Special;

class SpecialItem
{
    // These were once properties, now they just reference the enum's stuff
    public string $value { get => $this->item->getValueForFilter(); }
    public string $label { get => $this->item->getLabel(); }
    public string $faIcon { get => $this->item->getFaIcon(); }

    public function __construct(
        public readonly Special $item,
        public readonly int $count,
        public readonly float $popularity,
    ) {
    }

    public static function from(MutableSpecialItem $source, int $totalForPopularity): self
    {
        return new self(
            $source->item,
            $source->count,
            Item::calcPopular($source->count, $totalForPopularity),
        );
    }
}
