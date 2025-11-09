<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self ToWholeOrder()
 * @method static self ToSelectedItems()
 * @method static self ToSelectedCategories()
 * @method static self DontApply()
 */

final class DiscountOptionEnum extends Enum
{
    protected static function labels(): array
    {
        return [
            'ToWholeOrder' => 'Apply discount to the whole order',
            'ToSelectedItems' => 'Apply discount to selected items',
            'ToSelectedCategories' => 'Apply discount to selected categories',
            'DontApply' => "Don't apply",
        ];
    }

    protected static function values(): array
    {
        return [
            'ToWholeOrder' => 1,
            'ToSelectedItems' => 2,
            'ToSelectedCategories' => 3,
            'DontApply' => 4,
        ];
    }
}
