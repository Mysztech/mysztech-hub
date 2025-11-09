<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self Square()
 * @method static self Circle()
 * @method static self Hexagon()
 */

final class ItemShapeEnum extends Enum
{
    protected static function values(): array
    {
        return [
            'Square' => 1,
            'Circle' => 2,
            'Hexagon' => 3,
        ];
    }
}
