<?php

declare(strict_types=1);

namespace App\Filtering\FiltersData;

use App\Filtering\FiltersData\Builder\MutableFilterData;
use App\Filtering\FiltersData\Data\ItemVec;
use App\Filtering\FiltersData\Data\SpecialItemVec;

readonly class FilterData
{
    public function __construct(
        public ItemVec $items,
        public SpecialItemVec $specialItems,
    ) {
    }

    public static function from(MutableFilterData $source, int $totalForPopularity): self
    {
        return new FilterData(
            ItemVec::from($source->items, $totalForPopularity),
            SpecialItemVec::from($source->specialItems, $totalForPopularity),
        );
    }
}
