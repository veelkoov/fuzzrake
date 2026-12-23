<?php

declare(strict_types=1);

namespace App\Filtering\Filters\Query;

use App\Filtering\RequestsHandling\QueryBuilderUtils;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\QueryBuilder;

final class NullableBooleanColumnFilter
{
    public function __construct(
        private readonly string $columnRef,
    ) {
    }

    public function applyChoicesTo(bool $wantsTrue, bool $wantsFalse, bool $wantsNull, QueryBuilder $builder): void
    {
        if ($wantsFalse === $wantsTrue && $wantsTrue === $wantsNull) {
            return;
        }

        $conditions = [];

        if ($wantsNull) {
            $conditions[] = $builder->expr()->isNull($this->columnRef);
        }

        if ($wantsTrue) {
            $aTrue = QueryBuilderUtils::getUniqueId();
            $conditions[] = $builder->expr()->eq($this->columnRef, ":$aTrue");
            $builder->setParameter($aTrue, true, ParameterType::BOOLEAN);
        }

        if ($wantsFalse) {
            $aFalse = QueryBuilderUtils::getUniqueId();
            $conditions[] = $builder->expr()->eq($this->columnRef, ":$aFalse");
            $builder->setParameter($aFalse, false, ParameterType::BOOLEAN);
        }

        QueryBuilderUtils::andWhere($builder, $conditions);
    }
}
