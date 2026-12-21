<?php

declare(strict_types=1);

namespace App\Filtering\RequestsHandling;

use App\Data\Definitions\Features;
use App\Data\Definitions\Offers;
use App\Data\Definitions\Products;
use App\Data\Definitions\Styles;
use App\Filtering\Filters\PaymentPlansFilter;
use App\Filtering\FiltersData\FilterData;
use App\Filtering\FiltersData\Item;
use App\Filtering\FiltersData\SpecialItem;
use App\Filtering\Special;
use App\Service\DataService;
use App\Species\SpeciesService;
use Veelkoov\Debris\Sets\StringSet;
use Veelkoov\Debris\Vecs\StringVec;

class FiltersValidChoicesFilter
{
    public function __construct(
        // TODO: This will possibly only contain filters or be eliminated
        private readonly DataService $dataService,
        private readonly SpeciesService $speciesService,
        private readonly PaymentPlansFilter $paymentPlansFilter,
    ) {
    }

    public function getOnlyValidChoices(Choices $choices): Choices
    {
        $countries = self::onlyValidValues($choices->countries,
            $this->dataService->getCountries(), Special::UNKNOWN);
        $states = self::onlyValidValues($choices->states,
            $this->dataService->getStates(), Special::UNKNOWN);
        $languages = self::onlyValidValues($choices->languages,
            $this->dataService->getLanguages(), Special::UNKNOWN);

        $styles = self::onlyValidValues($choices->styles,
            new StringSet(Styles::getValues()), Special::UNKNOWN, Special::OTHER);
        $features = self::onlyValidValues($choices->features,
            new StringSet(Features::getValues()), Special::UNKNOWN, Special::OTHER);
        $products = self::onlyValidValues($choices->products,
            new StringSet(Products::getValues()), Special::UNKNOWN, Special::OTHER);
        $offers = self::onlyValidValues($choices->offers,
            new StringSet(Offers::getValues()), Special::UNKNOWN);

        $species = self::onlyValidValues($choices->species,
            $this->speciesService->getValidNames(), Special::UNKNOWN);

        $openFor = self::onlyValidValues($choices->openFor,
            $this->dataService->getOpenFor(), Special::NOT_TRACKED, Special::TRACKING_ISSUES);

        $paymentPlans = self::onlyValidValues2($choices->paymentPlans, $this->paymentPlansFilter->getData());

        return new Choices(
            $choices->creatorId,
            $choices->textSearch,
            $countries,
            $states,
            $languages,
            $styles,
            $features,
            $products,
            $offers,
            $openFor,
            $species,
            $paymentPlans,
            $choices->isAdult,
            $choices->wantsSfw,
            $choices->wantsHidden,
            $choices->creatorMode,
            $choices->pageNumber,
        );
    }

    private static function onlyValidValues2(StringSet $choices, FilterData $data): StringSet // FIXME: duh
    {
        return $choices->intersect(StringVec::mapFrom($data->items, static fn (Item $item) => $item->value)
            ->plusAll(StringVec::mapFrom($data->specialItems, static fn (SpecialItem $item) => $item->item->getValueForFilter())));
    }

    private static function onlyValidValues(StringSet $givenOptions, StringSet $validOptions, Special ...$additionalValidOptions): StringSet // FIXME: replace w/above
    {
        $additionalValidOptions = arr_map($additionalValidOptions, static fn (Special $special) => $special->getValueForFilter());

        return $givenOptions->intersect($validOptions->plusAll($additionalValidOptions));
    }
}
