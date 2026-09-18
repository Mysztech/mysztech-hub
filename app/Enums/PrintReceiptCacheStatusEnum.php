<?php

namespace App\Enums;

use App\Enums\Concerns\AcceptsIntValues;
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
    use AcceptsIntValues;

    protected static function values(): array
    {
        // Values are strings (not ints) because Laravel's enum() column type
        // compiles to varchar on PostgreSQL (MySQL's native ENUM has no
        // equivalent there -- see PostgresGrammar::typeEnum). Binding an int
        // against that varchar column makes PostgreSQL throw "operator does
        // not exist: character varying = integer"; MySQL silently coerces
        // the same comparison, which is why this only surfaced after moving
        // to PostgreSQL. Keep these as strings so every ->value used in
        // query bindings matches the column's actual type on both drivers.
        return [
            'Success' => '1',
            'Pending' => '2',
            'Failed' => '3',
            'Canceled' => '4',
            'Processing' => '5',
        ];
    }

    protected static function labels(): array
    {
        return [
            'Success' => 'Success',
            'Pending' => 'Pending',
            'Failed' => 'Failed',
            'Canceled' => 'Canceled',
            'Processing' => 'Processing',
        ];
    }
}
