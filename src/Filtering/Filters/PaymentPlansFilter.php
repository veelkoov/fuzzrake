<?php

declare(strict_types=1);

namespace App\Filtering\Filters;

use App\Filtering\Filters\Query\NullableBooleanColumnFilter;
use App\Filtering\FiltersData\Builder\MutableFilterData;
use App\Filtering\FiltersData\Builder\MutableSpecialItem;
use App\Filtering\FiltersData\FilterData;
use App\Filtering\RequestsHandling\FiltersChoices;
use App\Filtering\Special;
use App\Repository\CreatorRepository;
use App\Service\DataService;
use Doctrine\ORM\QueryBuilder;
use Override;

class PaymentPlansFilter implements Filter
{
    private const string PAYPLANS_SUPPORTED = 'Available';
    private const string PAYPLANS_NONE = 'Not available';

    public function __construct(
        private readonly CreatorRepository $creatorRepository,
        private readonly DataService $dataService,
    ) {
    }

    #[Override]
    public function getData(): FilterData
    {
        $stats = $this->creatorRepository->getActiveOffersPaymentPlansStats();

        $result = new MutableFilterData(MutableSpecialItem::newUnknown($stats->getOrDefaultOf(null, 0)));
        $result->items->addOrIncItem(self::PAYPLANS_NONE, $stats->getOrDefaultOf(false, 0));
        $result->items->addOrIncItem(self::PAYPLANS_SUPPORTED, $stats->getOrDefaultOf(true, 0));

        return FilterData::from($result, $this->dataService->countActiveCreators());
    }

    #[Override]
    public function applyQuery(QueryBuilder $builder, FiltersChoices $filtersChoices): void
    {
        new NullableBooleanColumnFilter('d_c.offersPaymentPlans')->applyChoicesTo(
            $filtersChoices->paymentPlans->contains(self::PAYPLANS_SUPPORTED),
            $filtersChoices->paymentPlans->contains(self::PAYPLANS_NONE),
            $filtersChoices->paymentPlans->contains(Special::UNKNOWN->getValueForFilter()),
            $builder,
        );
    }
}
