<?php

declare(strict_types=1);

namespace App\Filtering\Filters;

use App\Filtering\FiltersData\Builder\MutableFilterData;
use App\Filtering\FiltersData\Builder\MutableSpecialItem;
use App\Filtering\FiltersData\FilterData;
use App\Filtering\RequestsHandling\FiltersChoices;
use App\Filtering\RequestsHandling\SingleColumnSingleValueFilter;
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
    public function applyQuery(QueryBuilder $builder, FiltersChoices $choices): void
    {
        if (!$choices->hidden->contains(Special::INCLUDE_HIDDEN->getValueForFilter())) {
            new SingleColumnSingleValueFilter('d_c.hiddenReason', nullable: false)
                ->applyChoicesTo(StringSet::of(''), $builder);
        }
    }
}
