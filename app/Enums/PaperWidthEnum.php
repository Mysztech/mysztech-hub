<?php

namespace App\Enums;

use App\Enums\Concerns\AcceptsIntValues;
use Spatie\Enum\Laravel\Enum;

/**
 * @method static self PaperWidth80()
 * @method static self PaperWidth58()
 */
final class PaperWidthEnum extends Enum
{
    use AcceptsIntValues;

    protected static function labels(): array
    {
        return [
            'PaperWidth80' => '80',
            'PaperWidth58' => '58',
        ];
    }

    protected static function values(): array
    {
        // Values are strings (not ints): printer_settings.paper_width and
        // print_receipt_cache.paper_width are plain varchar columns
        // (Blueprint::string()). Binding a PHP int against a varchar column
        // makes PostgreSQL throw "operator does not exist: character
        // varying = integer" under this connection's emulated prepares;
        // MySQL silently coerces the same comparison. Keep these as strings
        // so every ->value assigned to those columns matches their actual
        // type on both drivers.
        return [
            'PaperWidth80' => '1',
            'PaperWidth58' => '2',
        ];
    }
}
