<?php

declare(strict_types=1);

namespace App\Filtering\Filters;

use App\Data\Definitions\Fields\Field;
use App\Filtering\FiltersData\Builder\MutableFilterData;
use App\Filtering\FiltersData\Builder\SpecialItems;
use App\Filtering\FiltersData\FilterData;
use App\Service\DataService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class StateFilterDataProvider implements Filter
{
    public function __construct(
        #[Autowire(param: 'app.filters.states')] private readonly array $states,
        private readonly DataService $dataService,
    ) {
    }

    #[\Override]
    public function getFilterData(): FilterData
    {
        $unknown = SpecialItems::newUnknown();
        $other = SpecialItems::newOther();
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
}
