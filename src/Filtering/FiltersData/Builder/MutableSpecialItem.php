<?php

declare(strict_types=1);

namespace App\Filtering\FiltersData\Builder;

use App\Filtering\Special;

class MutableSpecialItem
{
    public function __construct(
        public readonly Special $item,
        public private(set) int $count = 0,
    ) {
    }

    public function incCount(int $number = 1): void
    {
        $this->count += $number;
    }

    public static function newNotTracked(int $initialValue): MutableSpecialItem
    {
        return new MutableSpecialItem(Special::NOT_TRACKED, $initialValue);
    }

    public static function newUnknown(int $initialValue = 0): MutableSpecialItem
    {
        return new MutableSpecialItem(Special::UNKNOWN, $initialValue);
    }

    public static function newOther(int $initialValue = 0): MutableSpecialItem
    {
        return new MutableSpecialItem(Special::OTHER, $initialValue);
    }

    public static function newHidden(int $initialValue): MutableSpecialItem
    {
        return new MutableSpecialItem(Special::INCLUDE_HIDDEN, $initialValue);
    }

    public static function newTrackingIssues(int $initialValue): MutableSpecialItem
    {
        return new MutableSpecialItem(Special::TRACKING_ISSUES, $initialValue);
    }
}
