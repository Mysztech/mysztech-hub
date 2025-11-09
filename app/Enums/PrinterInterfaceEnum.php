<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self USB()
 * @method static self Ethernet()
 * @method static self Bluetooth()
 */
final class PrinterInterfaceEnum extends Enum
{
    protected static function values(): array
    {
        return [
            'USB' => 1,
            'Ethernet' => 2,
            'Bluetooth' => 3,
        ];
    }

    protected static function labels(): array
    {
        return [
            'USB' => 'USB',
            'Ethernet' => 'Ethernet',
            'Bluetooth' => 'Bluetooth',
        ];
    }

    public static function toArray(): array
    {
        $array = [];
        foreach (static::cases() as $case) {
            $array[$case->value] = $case->label;
        }
        return $array;
    }
}
