<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self Card()
 * @method static self Cheque()
 * @method static self Other()
 * @method static self Cash()
 */
final class PaymentTypeCategoryEnum extends Enum
{
    protected static function values(): array
    {
        return [
            'Card' => 1,
            'Cheque' => 2,
            'Other' => 3,
            'Cash' => 4,
        ];
    }
}
