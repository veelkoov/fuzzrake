<?php

declare(strict_types=1);

namespace App\Data;

use Veelkoov\Debris\Maps\StringToString;

interface FieldChoicesProvider
{
    public function getFilterChoices(): StringToString;
}
