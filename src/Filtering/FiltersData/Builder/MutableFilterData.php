<?php

declare(strict_types=1);

namespace App\Filtering\FiltersData\Builder;

readonly class MutableFilterData
{
    public MutableSet $items;
    public MutableSpecialItemVec $specialItems;

    public function __construct(
        MutableSpecialItem ...$specialItems,
    ) {
        $this->items = new MutableSet();
        $this->specialItems = new MutableSpecialItemVec($specialItems);
    }
}
