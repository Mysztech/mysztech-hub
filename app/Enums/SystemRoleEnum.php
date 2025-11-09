<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self Owner()
 */
final class SystemRoleEnum extends Enum
{
    protected static function values(): array
    {
        return [
            'Owner' => 'Owner',
        ];
    }

    protected static function labels(): array
    {
        return [
            'Owner' => 'Owner',
        ];
    }
}
