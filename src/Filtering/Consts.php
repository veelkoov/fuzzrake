<?php

declare(strict_types=1);

namespace App\Filtering;

use App\Utils\Traits\UtilityClass;

final class Consts // FIXME: Eliminate
{
    use UtilityClass;

    public const string FILTER_LABEL_PAYPLANS_NONE = 'Not available'; // FIXME
    public const string FILTER_LABEL_PAYPLANS_SUPPORTED = 'Available'; // FIXME

    public const string FILTER_VALUE_PAYPLANS_SUPPORTED = self::FILTER_LABEL_PAYPLANS_SUPPORTED; // FIXME
    public const string FILTER_VALUE_PAYPLANS_NONE = self::FILTER_LABEL_PAYPLANS_NONE; // FIXME
}
