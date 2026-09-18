<?php

namespace App\Enums;

use App\Enums\Concerns\AcceptsIntValues;
use Spatie\Enum\Laravel\Enum;

/**
 * @method static self Card()
 * @method static self Cheque()
 * @method static self Other()
 * @method static self Cash()
 */
final class PaymentTypeCategoryEnum extends Enum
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
            'Card' => '1',
            'Cheque' => '2',
            'Other' => '3',
            'Cash' => '4',
        ];
    }
}
