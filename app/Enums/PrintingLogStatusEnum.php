<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self Success()
 * @method static self Failed()
 */

final class PrintingLogStatusEnum extends Enum
{
    protected static function values(): array
    {
        return [
            'Success' => 1,
            'Failed' => 2,
        ];
    }

    protected static function labels(): array
    {
        return [
            'Success' => "Success",
            'Failed' => "Failed",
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
