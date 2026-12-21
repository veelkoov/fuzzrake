<?php

declare(strict_types=1);

namespace App\Filtering\FiltersData;

use App\Data\Definitions\Fields\Field;
use App\Filtering\Consts;
use App\Filtering\FiltersData\Builder\MutableFilterData;
use App\Filtering\FiltersData\Builder\MutableSpecialItem;
use App\Filtering\FiltersData\Data\ItemList;
use App\Filtering\FiltersData\Data\SpecialItemList;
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
    ) {
    }

    /**
     * @throws UnexpectedResultException
     */
    public function getCachedFiltersTplData(): FiltersData
    {
        return $this->cache->get(fn () => new FiltersData(
            $this->getValuesFilterData(Field::PRODUCTS, Field::OTHER_PRODUCTS),
            $this->getValuesFilterData(Field::STYLES, Field::OTHER_STYLES),
            $this->getPaymentPlans(),
            $this->getValuesFilterData(Field::FEATURES, Field::OTHER_FEATURES),
            $this->getValuesFilterData(Field::OFFERS),
            $this->getOpenFor(),
            $this->getValuesFilterData(Field::LANGUAGES),
            $this->getCountriesFilterData(),
            $this->getStatesFilterData(),
            $this->speciesFilterService->getFilterData(),
            $this->getHiddenFilterData(),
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

    private function getPaymentPlans(): FilterData
    {
        $stats = $this->creatorRepository->getActiveOffersPaymentPlansStats();

        $result = new MutableFilterData(MutableSpecialItem::newUnknown($stats->getOrDefaultOf(null, 0)));
        $result->items->addOrIncItem(Consts::FILTER_VALUE_PAYPLANS_NONE, $stats->getOrDefaultOf(false, 0));
        $result->items->addOrIncItem(Consts::FILTER_VALUE_PAYPLANS_SUPPORTED, $stats->getOrDefaultOf(true, 0));

        return FilterData::from($result, $this->dataService->countActiveCreators());
    }

    /**
     * @throws UnexpectedResultException
     */
    private function getHiddenFilterData(): FilterData
    {
        $hiddenCount = $this->dataService->countAllCreators() - $this->dataService->countActiveCreators();

        return FilterData::from(new MutableFilterData(MutableSpecialItem::newHidden($hiddenCount)), $this->dataService->countAllCreators());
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

        $specialItems = SpecialItemList::from($specialItems, $this->dataService->countActiveCreators());

        $items = ItemList::mapFrom(
            $this->dataService->countDistinctInActiveCreatorsHaving($primaryField),
            fn (int $count, string $item): Item => new Item($item, $item, $count, Item::calcPopular($count, $this->dataService->countActiveCreators())),
        );

        return new FilterData($items, $specialItems);
    }
}
