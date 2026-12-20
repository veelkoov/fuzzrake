<?php

declare(strict_types=1);

namespace App\Filtering\FiltersData\Builder;

use App\Filtering\Special;
use App\Utils\Traits\UtilityClass;

final class SpecialItems
{
    use UtilityClass;

    public static function newUnknown(int $initialValue = 0): MutableSpecialItem
    {
        return new MutableSpecialItem(Special::UNKNOWN, $initialValue);
    }

    public static function newOther(int $initialValue = 0): MutableSpecialItem
    {
        return new MutableSpecialItem(Special::OTHER, $initialValue);
    }

    public static function newTrackingIssues(int $initialValue): MutableSpecialItem
    {
        return new MutableSpecialItem(Special::TRACKING_ISSUES, $initialValue);
    }

    public static function newNotTracked(int $initialValue): MutableSpecialItem
    {
        return new MutableSpecialItem(Special::NOT_TRACKED, $initialValue);
    }

    public static function newHidden(int $initialValue): MutableSpecialItem
    {
        return new MutableSpecialItem(Special::INCLUDE_HIDDEN, $initialValue);
    }
}
