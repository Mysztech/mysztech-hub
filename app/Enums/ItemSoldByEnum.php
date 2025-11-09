<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self Item()
 * @method static self Measurement()
 */

final class ItemSoldByEnum extends Enum
{
    protected static function values(): array
    {
        return [
            'Item' => 1,
            'Measurement' => 2,
        ];
    }
}
