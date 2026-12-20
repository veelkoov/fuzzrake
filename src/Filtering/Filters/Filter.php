<?php

declare(strict_types=1);

namespace App\Filtering\Filters;

use App\Filtering\FiltersData\FilterData;

interface Filter
{
    public function getFilterData(): FilterData;

    public function applyChoices(): void;
}
