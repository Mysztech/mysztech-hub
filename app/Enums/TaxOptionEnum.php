<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self ToAllItems()
 * @method static self ToSelectedItems()
 * @method static self ToSelectedCategories()
 * @method static self DontApply()
 */

final class TaxOptionEnum extends Enum
{
    protected static function labels(): array
    {
        return [
            // 'ToNewItems' => 'Apply tax to the new items',
            // 'ToExistingItems' => 'Apply tax to existing items',
            'ToAllItems' => 'Apply tax to all new and existing items',
            'ToSelectedItems' => 'Apply tax to selected items',
            'ToSelectedCategories' => 'Apply tax to selected categories',
            'DontApply' => "Don't apply",
        ];
    }

    protected static function values(): array
    {
        return [
            // 'ToNewItems' => 1,
            // 'ToExistingItems' => 2,
            'ToAllItems' => 3,
            'ToSelectedItems' => 4,
            'ToSelectedCategories' => 5,
            'DontApply' => 6,
        ];
    }
}
