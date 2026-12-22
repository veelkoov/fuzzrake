<?php

declare(strict_types=1);

namespace App\Filtering\Filters;

use App\Data\Definitions\Fields\Field;
use App\Filtering\FiltersData\Builder\MutableFilterData;
use App\Filtering\FiltersData\Builder\MutableSpecialItem;
use App\Filtering\FiltersData\FilterData;
use App\Filtering\RequestsHandling\FiltersChoices;
use App\Service\DataService;
use Doctrine\ORM\QueryBuilder;
use Override;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class StateFilter implements Filter
{
    public function __construct(
        #[Autowire(param: 'app.filters.states')] private readonly array $states,
        private readonly DataService $dataService,
    ) {
    }

    #[Override]
    public function getData(): FilterData
    {
        $unknown = MutableSpecialItem::newUnknown();
        $other = MutableSpecialItem::newOther();
        $result = new MutableFilterData($unknown, $other);

        $statesData = $this->dataService->countDistinctInActiveCreatorsHaving(Field::STATE);

        foreach ($statesData as $state => $count) {
            if ('' === $state) {
                $unknown->incCount($count);
            } elseif (!arr_contains($this->states, $state)) {
                $other->incCount();
            } else {
                $result->items->addOrIncItem($state, $count);
            }
        }

        return FilterData::from($result, $this->dataService->countActiveCreators());
    }

    #[Override]
    public function applyQuery(QueryBuilder $builder, FiltersChoices $filtersChoices): void
    {
        // TODO: Implement applyQuery() method.
    }
}
