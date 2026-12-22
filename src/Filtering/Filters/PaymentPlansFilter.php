<?php

declare(strict_types=1);

namespace App\Filtering\Filters;

use App\Filtering\FiltersData\Builder\MutableFilterData;
use App\Filtering\FiltersData\Builder\MutableSpecialItem;
use App\Filtering\FiltersData\FilterData;
use App\Filtering\RequestsHandling\FiltersChoices;
use App\Filtering\RequestsHandling\QueryBuilderUtils;
use App\Filtering\Special;
use App\Repository\CreatorRepository;
use App\Service\DataService;
use Doctrine\DBAL\ParameterType;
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
    public function applyQuery(QueryBuilder $builder, FiltersChoices $choices): void
    {
        if ($choices->paymentPlans->isNotEmpty()) {
            $this->applyOptionalBoolean($builder, 'd_c.offersPaymentPlans',
                $choices->paymentPlans->contains(self::PAYPLANS_SUPPORTED),
                $choices->paymentPlans->contains(self::PAYPLANS_NONE),
                $choices->paymentPlans->contains(Special::UNKNOWN->getValueForFilter()),
            );
        }
    }

    private function applyOptionalBoolean(QueryBuilder $builder, string $fieldReference, bool $wantsTrue,
        bool $wantsFalse, bool $wantsNull): void // TODO: Should be an utility
    {
        if ($wantsFalse && $wantsTrue && $wantsNull) {
            return;
        }

        $conditions = [];

        if ($wantsNull) {
            $conditions[] = $builder->expr()->isNull($fieldReference);
        }

        if ($wantsTrue) {
            $aTrue = QueryBuilderUtils::getUniqueId();
            $conditions[] = $builder->expr()->eq($fieldReference, ":$aTrue");
            $builder->setParameter($aTrue, true, ParameterType::BOOLEAN);
        }

        if ($wantsFalse) {
            $aFalse = QueryBuilderUtils::getUniqueId();
            $conditions[] = $builder->expr()->eq($fieldReference, ":$aFalse");
            $builder->setParameter($aFalse, false, ParameterType::BOOLEAN);
        }

        QueryBuilderUtils::andWhere($builder, $conditions);
    }
}
