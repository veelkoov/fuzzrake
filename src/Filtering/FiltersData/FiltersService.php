<?php

declare(strict_types=1);

namespace App\Filtering\FiltersData;

use App\Data\Definitions\Fields\Field;
use App\Filtering\Filters\Filter;
use App\Filtering\Filters\HiddenFilter;
use App\Filtering\Filters\PaymentPlansFilter;
use App\Filtering\FiltersData\Builder\MutableFilterData;
use App\Filtering\FiltersData\Builder\MutableSpecialItem;
use App\Filtering\FiltersData\Data\ItemVec;
use App\Filtering\FiltersData\Data\SpecialItemVec;
use App\Repository\CreatorOfferStatusRepository;
use App\Repository\CreatorRepository;
use App\Repository\CreatorVolatileDataRepository;
use App\Service\Cache;
use App\Service\CountriesDataService;
use App\Service\DataService;
use App\Species\SpeciesFilterService;
use App\ValueObject\CacheTags;
use Doctrine\ORM\UnexpectedResultException;

class FiltersService
{
    public function __construct(
        private readonly CreatorRepository $creatorRepository,
        private readonly CreatorOfferStatusRepository $offerStatusRepository,
        private readonly CreatorVolatileDataRepository $creatorVolatileDataRepository,
        private readonly CountriesDataService $countriesDataService,
        private readonly DataService $dataService,
        private readonly SpeciesFilterService $speciesFilterService,
        private readonly Cache $cache,
        private readonly PaymentPlansFilter $paymentPlansFilter,
        private readonly HiddenFilter $hiddenFilter,
    ) {
    }

    /** @return list<Filter> */
    public function getFilters(): array
    {
        return [
            $this->paymentPlansFilter,
            $this->hiddenFilter,
            // TODO: All should be here. Refactor all getXFilterData.
        ];
    }

    /**
     * @throws UnexpectedResultException
     */
    public function getCachedFiltersTplData(): FiltersData
    {
        return $this->cache->get(fn () => new FiltersData(
            $this->getValuesFilterData(Field::PRODUCTS, Field::OTHER_PRODUCTS),
            $this->getValuesFilterData(Field::STYLES, Field::OTHER_STYLES),
            $this->paymentPlansFilter->getData(),
            $this->getValuesFilterData(Field::FEATURES, Field::OTHER_FEATURES),
            $this->getValuesFilterData(Field::OFFERS),
            $this->getOpenFor(),
            $this->getValuesFilterData(Field::LANGUAGES),
            $this->getCountriesFilterData(),
            $this->getStatesFilterData(),
            $this->speciesFilterService->getFilterData(),
            $this->hiddenFilter->getData(),
        ), CacheTags::CREATORS, __METHOD__);
    }

    public function getCountriesFilterData(): FilterData
    {
        $unknown = MutableSpecialItem::newUnknown();
        $result = new MutableFilterData($unknown);

        foreach ($this->countriesDataService->getRegions() as $regionName) {
            $result->items->addComplexItem($regionName, $regionName, 0);
        }

        $countriesData = $this->dataService->countDistinctInActiveCreatorsHaving(Field::COUNTRY);

        foreach ($countriesData as $countryCode => $count) {
            if ('' === $countryCode) {
                $unknown->incCount($count);
                continue;
            }

            $region = $this->countriesDataService->getRegionFrom($countryCode);
            $name = $this->countriesDataService->getNameFor($countryCode);

            $result->items[$region]->incCount($count);
            $result->items[$region]->subitems->addComplexItem($countryCode, $name, $count);
        }

        foreach ($result->items as $item) {
            $item->subitems->sort();
        }

        return FilterData::from($result, $this->dataService->countActiveCreators());
    }

    public function getStatesFilterData(): FilterData
    {
        $unknown = MutableSpecialItem::newUnknown();
        $result = new MutableFilterData($unknown);

        $statesData = $this->dataService->countDistinctInActiveCreatorsHaving(Field::STATE);

        foreach ($statesData as $state => $count) {
            if ('' === $state) {
                $unknown->incCount($count);
                continue;
            }

            $result->items->addOrIncItem($state, $count);
        }

        return FilterData::from($result, $this->dataService->countActiveCreators());
    }

    /**
     * @throws UnexpectedResultException
     */
    private function getOpenFor(): FilterData
    {
        $trackedCount = $this->creatorRepository->getCsTrackedCount();
        $issuesCount = $this->creatorVolatileDataRepository->getCsTrackingIssuesCount();
        $activeCount = $this->dataService->countActiveCreators();
        $nonTrackedCount = $activeCount - $trackedCount;

        $trackingIssues = MutableSpecialItem::newTrackingIssues($issuesCount);
        $notTracked = MutableSpecialItem::newNotTracked($nonTrackedCount);
        $result = new MutableFilterData($trackingIssues, $notTracked);

        foreach ($this->offerStatusRepository->getDistinctWithOpenCount() as $offer => $openCount) {
            $result->items->addComplexItem($offer, $offer, $openCount);
        }

        return FilterData::from($result, $this->dataService->countActiveCreators());
    }

    public function getValuesFilterData(Field $primaryField, ?Field $otherField = null): FilterData
    {
        $fields = arr_filter_nulls([$primaryField, $otherField]);

        $unknownCount = $this->dataService->countActiveCreators()
            - $this->dataService->countActiveCreatorsHavingAnyOf(...$fields);
        $specialItems = [MutableSpecialItem::newUnknown($unknownCount)];

        if (null !== $otherField) {
            $specialItems[] = MutableSpecialItem::newOther($this->dataService->countActiveCreatorsHavingAnyOf($otherField));
        }

        $specialItems = SpecialItemVec::from($specialItems, $this->dataService->countActiveCreators());

        $items = ItemVec::mapFrom(
            $this->dataService->countDistinctInActiveCreatorsHaving($primaryField),
            fn (int $count, string $item): Item => new Item($item, $item, $count, Item::calcPopular($count, $this->dataService->countActiveCreators())),
        );

        return new FilterData($items, $specialItems);
    }
}
