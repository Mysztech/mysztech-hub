<?php

namespace App\Enums\Concerns;

/**
 * For Spatie enums whose values are numeric strings ('1', '2', ...).
 *
 * PHP coerces numeric-string array keys to ints, so Filament Select options
 * built from toArray() submit int 1, which Spatie's strict comparison would
 * not match against the string '1'. Normalise ints to strings before lookup.
 */
trait AcceptsIntValues
{
    public function __construct($value)
    {
        parent::__construct(is_int($value) ? (string) $value : $value);
    }
}
