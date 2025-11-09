<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self PaperWidth80()
 * @method static self PaperWidth58()
 */
final class PaperWidthEnum extends Enum
{
    protected static function labels(): array
    {
        return [
            'PaperWidth80' => '80',
            'PaperWidth58' => '58',
        ];
    }

    protected static function values(): array
    {
        return [
            'PaperWidth80' => 1,
            'PaperWidth58' => 2,
        ];
    }
}
