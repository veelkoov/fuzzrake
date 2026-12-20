<?php

declare(strict_types=1);

namespace App\Filtering\RequestsHandling;

use App\Data\Definitions\Features;
use App\Data\Definitions\Offers;
use App\Data\Definitions\Products;
use App\Data\Definitions\Styles;
use App\Filtering\Consts;
use App\Filtering\Special;
use App\Service\DataService;
use App\Species\SpeciesService;
use Veelkoov\Debris\Sets\StringSet;

class FiltersValidChoicesFilter
{
    public function __construct(
        private readonly DataService $dataService,
        private readonly SpeciesService $speciesService,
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

        $paymentPlans = self::onlyValidValues($choices->paymentPlans,
            StringSet::of(Consts::FILTER_VALUE_PAYPLANS_SUPPORTED, Consts::FILTER_VALUE_PAYPLANS_NONE, Special::UNKNOWN->getValueForFilter()));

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

    private static function onlyValidValues(StringSet $givenOptions, StringSet $validOptions, Special ...$additionalValidOptions): StringSet
    {
        $additionalValidOptions = arr_map($additionalValidOptions, static fn (Special $special) => $special->getValueForFilter());

        return $givenOptions->intersect($validOptions->plusAll($additionalValidOptions));
    }
}
