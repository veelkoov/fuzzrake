<?php

declare(strict_types=1);

namespace App\Filtering;

enum Special: string
{
    case UNKNOWN = '?';
    case OTHER = '*';
    case TRACKING_ISSUES = '!';
    case NOT_TRACKED = '-';
    case INCLUDE_HIDDEN = '.';

    public function getValueForFilter(): string
    {
        return $this->value;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::UNKNOWN => 'Unknown', // grep-special-label-unknown
            self::OTHER => 'Other', // grep-special-label-other
            self::TRACKING_ISSUES => 'Tracking issues', // grep-special-label-tracking-issues
            self::NOT_TRACKED => 'Not tracked', // grep-special-label-not-tracked
            self::INCLUDE_HIDDEN => 'Show', // grep-special-label-show-hidden
        };
    }

    public function getFaIcon(): string
    {
        return match ($this) {
            self::UNKNOWN => 'fas fa-question-circle',
            self::OTHER => 'fas fa-asterisk',
            self::TRACKING_ISSUES => 'fa fa-exclamation-triangle',
            self::NOT_TRACKED => 'fas fa-question-circle',
            self::INCLUDE_HIDDEN => 'fa fa-play-pause',
        };
    }
}
