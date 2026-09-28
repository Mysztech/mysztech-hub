<?php

namespace App\Enums;

use App\Enums\Concerns\AcceptsIntValues;
use Spatie\Enum\Laravel\Enum;

/**
 * @method static self In()
 * @method static self Out()
 * @method static self Adjustment()
 */
final class TransactionTypeEnum extends Enum
{
    use AcceptsIntValues;

    protected static function values(): array
    {
        // Values are strings (not ints): inventory_transactions.type is a
        // Postgres varchar (Blueprint::enum() compiles to varchar there --
        // see PostgresGrammar::typeEnum; MySQL's native ENUM has no
        // equivalent). Binding a PHP int against that varchar column makes
        // PostgreSQL throw "operator does not exist: character varying =
        // integer" under this connection's emulated prepares; MySQL
        // silently coerces the same comparison. Keep these as strings so
        // every ->value used in query bindings or written to the column
        // matches its actual type on both drivers.
        return [
            'In' => '1',
            'Out' => '2',
            'Adjustment' => '3',
        ];
    }

    protected static function labels(): array
    {
        return [
            'In' => 'Stock In',
            'Out' => 'Stock Out',
            'Adjustment' => 'Stock Adjustment',
        ];
    }

    public static function toArray(): array
    {
        $array = [];
        foreach (self::cases() as $case) {
            $array[$case->value] = $case->label;
        }

        return $array;
    }
}
