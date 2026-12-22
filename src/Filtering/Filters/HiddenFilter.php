<?php

declare(strict_types=1);

namespace App\Filtering\Filters;

use App\Filtering\Filters\Query\TextColumnSingleValueFilter;
use App\Filtering\FiltersData\Builder\MutableFilterData;
use App\Filtering\FiltersData\Builder\MutableSpecialItem;
use App\Filtering\FiltersData\FilterData;
use App\Filtering\RequestsHandling\FilterChoices;
use App\Filtering\RequestsHandling\FiltersChoices;
use App\Filtering\Special;
use App\Service\DataService;
use Doctrine\ORM\QueryBuilder;
use Override;
use Veelkoov\Debris\Sets\StringSet;

class HiddenFilter implements Filter
{
    public function __construct(
        private readonly DataService $dataService,
    ) {
    }

    #[Override]
    public function getData(): FilterData
    {
        $totalCount = $this->dataService->countAllCreators();
        $hiddenCount = $totalCount - $this->dataService->countActiveCreators();

        return FilterData::from(new MutableFilterData(MutableSpecialItem::newHidden($hiddenCount)), $totalCount);
    }

    #[Override]
    public function applyQuery(QueryBuilder $builder, FiltersChoices $filtersChoices): void
    {
        // TODO: This is upside down; we should have a boolean column + text column instead.
        //       For now, if we want only active, we need to query for hiddenReason == ''
        $filterChoices = new FilterChoices($filtersChoices->hidden, Special::INCLUDE_HIDDEN);
        $selected = new StringSet($filterChoices->hasSpecial(Special::INCLUDE_HIDDEN) ? [] : ['']);

        new TextColumnSingleValueFilter('d_c.hiddenReason', nullable: false)->applyChoicesTo($selected, $builder);
    }
}
