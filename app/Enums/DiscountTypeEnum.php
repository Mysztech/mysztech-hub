<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self Percentage()
 * @method static self Amount()
 */

final class DiscountTypeEnum extends Enum
{
    protected static function values(): array
    {
        return [
            'Percentage' => 1,
            'Amount' => 2,
        ];
    }
}
