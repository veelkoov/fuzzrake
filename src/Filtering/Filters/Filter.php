<?php

declare(strict_types=1);

namespace App\Filtering\Filters;

use App\Filtering\FiltersData\FilterData;
use App\Filtering\RequestsHandling\Choices;
use Doctrine\ORM\QueryBuilder;

interface Filter
{
    public function getData(): FilterData;

    public function applyQuery(QueryBuilder $builder, Choices $choices): void;
}
