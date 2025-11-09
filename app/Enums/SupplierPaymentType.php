<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self NA()
 * @method static self Cash()
 * @method static self Credit()
 */
final class SupplierPaymentType extends Enum
{
    protected static function values(): array
    {
        return [
            'NA' => 1,
            'Cash' => 2,
            'Credit' => 3,
        ];
    }

    protected static function labels(): array
    {
        return [
            'NA' => 'N/A',
            'Cash' => 'Cash',
            'Credit' => 'Credit',
        ];
    }
}
