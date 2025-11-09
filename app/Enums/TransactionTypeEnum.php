<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self In()
 * @method static self Out()
 * @method static self Adjustment()
 */
final class TransactionTypeEnum extends Enum
{
    protected static function values(): array
    {
        return [
            'In' => 1,
            'Out' => 2,
            'Adjustment' => 3,
        ];
    }

    protected static function labels(): array
    {
        return [
            'In' => 'Stock In',
            'Out' => 'Stock Out',
            'Adjustment' => 'Stock Adjustment',
        ];
    }
}
