<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self SuperAdmin()
 * @method static self Staff()
 */
final class RoleEnum extends Enum
{
    protected static function values(): array
    {
        return [
            'SuperAdmin' => 1,
            'Staff' => 2,
        ];
    }

    protected static function labels(): array
    {
        return [
            'SuperAdmin' => 'super_admin',
            'Staff' => 'staff',
        ];
    }
}
