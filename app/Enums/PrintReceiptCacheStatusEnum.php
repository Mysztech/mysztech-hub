<?php

namespace App\Enums;

use Spatie\Enum\Laravel\Enum;

/**
 * @method static self Success()
 * @method static self Pending()
 * @method static self Failed()
 * @method static self Canceled()
 * @method static self Processing()
 */
final class PrintReceiptCacheStatusEnum extends Enum
{
    protected static function values(): array
    {
        return [
            'Success' => '1',
            'Pending' => '2',
            'Failed'  => '3',
            'Canceled' => '4',
            'Processing' => '5',
        ];
    }

    protected static function labels(): array
    {
        return [
            'Success' => 'Success',
            'Pending' => 'Pending',
            'Failed'  => 'Failed',
            'Canceled' => 'Canceled',
            'Processing' => 'Processing',
        ];
    }
}
