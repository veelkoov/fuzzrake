<?php

declare(strict_types=1);

namespace App\Filtering\RequestsHandling;

use App\Utils\Exceptions\UncheckedException;
use App\Utils\Json;
use App\Utils\Pagination\Pagination;
use JsonException;
use Veelkoov\Debris\Sets\StringSet;

readonly class FiltersChoices
{
    public function __construct(
        public string $creatorId,
        public string $textSearch,
        public StringSet $countries,
        public StringSet $states,
        public StringSet $languages,
        public StringSet $styles,
        public StringSet $features,
        public StringSet $products,
        public StringSet $offers,
        public StringSet $openFor,
        public StringSet $species,
        public StringSet $paymentPlans,
        public StringSet $hidden,
        public bool $isAdult,
        public bool $wantsSfw,
        public bool $creatorMode,
        public int $pageNumber,
        public int $pageSize = Pagination::PAGE_SIZE,
    ) {
    }

    public function getCacheDigest(): string
    {
        try {
            return hash('sha256', Json::encode($this));
        } catch (JsonException $exception) {
            throw new UncheckedException($exception);
        }
    }
}
