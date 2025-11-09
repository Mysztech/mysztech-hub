<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self PayIn()
 * @method static self PayOut()
 */

final class CashManagementTypeEnum extends Enum
{
    protected static function values(): array
    {
        return [
            'PayIn' => 1,
            'PayOut' => 2,
        ];
    }

    protected static function labels(): array
    {
        return [
            'PayIn' => "Pay In",
            'PayOut' => "Pay Out",
        ];
    }
}
