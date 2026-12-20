<?php

declare(strict_types=1);

namespace App\Filtering\FiltersData\Builder;

use App\Filtering\Special;

class MutableSpecialItem
{
    public function __construct(
        public readonly Special $item,
        public private(set) int $count = 0,
    ) {
    }

    public function incCount(int $number = 1): void
    {
        $this->count += $number;
    }
}
