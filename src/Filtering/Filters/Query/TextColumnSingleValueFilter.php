<?php

declare(strict_types=1);

namespace App\Filtering\Filters\Query;

use App\Filtering\RequestsHandling\FilterChoices;
use App\Filtering\RequestsHandling\QueryBuilderUtils;
use App\Filtering\Special;
use Doctrine\ORM\QueryBuilder;
use Veelkoov\Debris\Sets\StringSet;

final class TextColumnSingleValueFilter
{
    private const string DATA_VALUE_UNKNOWN = '';
    private bool $supportsOther { get => null !== $this->common; }

    /** @param list<string>|null $common */
    public function __construct(
        private readonly string $columnRef,
        private readonly bool $nullable,
        private readonly ?array $common = null,
    ) {
    }

    public function applyChoicesTo(StringSet $selected, QueryBuilder $builder): void
    {
        if ($selected->isEmpty()) {
            return;
        }

        // Filter OTHER no matter if we support them or not
        $choices = new FilterChoices($selected, Special::UNKNOWN, Special::OTHER);

        $valuesParamId = QueryBuilderUtils::getUniqueId();
        $conditions = ["$this->columnRef IN (:$valuesParamId)"];

        $selectedCommonValues = $choices->common;
        if ($choices->hasSpecial(Special::UNKNOWN)) {
            if ($this->nullable) {
                $conditions[] = "$this->columnRef IS NULL";
            } else {
                $selectedCommonValues = $selectedCommonValues->plus(self::DATA_VALUE_UNKNOWN);
            }
        }
        $builder->setParameter($valuesParamId, $selectedCommonValues->getValuesArray());

        if ($this->supportsOther && $choices->hasSpecial(Special::OTHER)) {
            $commonValuesParamId = QueryBuilderUtils::getUniqueId();
            $commonValues = $this->common;

            if ($this->nullable) {
                $conditions[] = "$this->columnRef IS NOT NULL AND $this->columnRef NOT IN (:$commonValuesParamId)";
            } else {
                $conditions[] = "$this->columnRef NOT IN (:$commonValuesParamId)";
                $commonValues[] = self::DATA_VALUE_UNKNOWN;
            }
            $builder->setParameter($commonValuesParamId, $commonValues);
        }

        QueryBuilderUtils::andWhere($builder, $conditions);
    }
}
