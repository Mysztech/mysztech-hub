<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self Added()
 * @method static self Included()
 */
final class TaxTypeEnum extends Enum
{
    protected static function values(): array
    {
        return [
            'Added' => 1,
            'Included' => 2,
        ];
    }
}
