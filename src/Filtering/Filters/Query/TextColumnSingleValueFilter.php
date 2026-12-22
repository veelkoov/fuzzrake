<?php

declare(strict_types=1);

namespace App\Filtering\Filters\Query;

use App\Filtering\RequestsHandling\QueryBuilderUtils;
use App\Filtering\Special;
use Doctrine\ORM\QueryBuilder;
use Veelkoov\Debris\Sets\StringSet;

readonly class TextColumnSingleValueFilter
{
    private const string DATA_VALUE_UNKNOWN = '';

    public function __construct(
        private string $columnRef,
        private bool $nullable,
    ) {
    }

    public function applyChoicesTo(StringSet $selected, QueryBuilder $builder): void
    {
        if ($selected->isEmpty()) {
            return;
        }

        $values = QueryBuilderUtils::getUniqueId();
        $conditions = ["$this->columnRef IN (:$values)"];

        if (!$this->nullable) {
            $selected = $selected->map(static fn ($value) => Special::UNKNOWN->getValueForFilter() === $value ? self::DATA_VALUE_UNKNOWN : $value);
        } elseif ($selected->contains(Special::UNKNOWN->getValueForFilter())) {
            $conditions[] = "$this->columnRef IS NULL";
            $selected = $selected->minus(Special::UNKNOWN->getValueForFilter());
        }

        $builder->setParameter($values, $selected);
        QueryBuilderUtils::andWhere($builder, $conditions);
    }
}
