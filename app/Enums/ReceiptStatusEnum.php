<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self Normal()
 * @method static self Refunded()
 * @method static self Cancelled()
 */
final class ReceiptStatusEnum extends Enum
{

    protected static function values(): array
    {
        return [
            'Normal' => 1,
            'Refunded' => 2,
            'Cancelled' => 3,
        ];
    }

    protected static function labels(): array
    {
        return [
            'Normal' => "Sale",
            'Refunded' => "Refund",
            'Cancelled' => "Cancel",
        ];
    }
}
