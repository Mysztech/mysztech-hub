<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Str;
use Throwable;

/**
 * Side-by-side rows for checking two versions of the same record: the server's
 * ("existing") next to the other side's ("received"). Shared by the sync change
 * traces (server row vs what a device sent) and the pusher trigger logs (server
 * row now vs what was broadcast).
 */
class FieldComparison
{
    /**
     * A field "differs" only when both sides have it and the values are not
     * equal once booleans, numbers and timestamps are normalised, so a
     * device's "1" vs the database's true is not reported as a change. A field
     * only one side has is listed but not counted as a difference: the other
     * side may simply have sent a subset. Timestamps come first, then
     * differing fields, then the rest.
     *
     * @param  array<string, mixed>  $existing
     * @param  array<string, mixed>  $received
     * @param  int|null  $maxLength  Cut displayed values at this many characters.
     * @return array<int, array{field: string, existing: ?string, received: ?string, differs: bool}>
     */
    public static function rows(array $existing, array $received, ?int $maxLength = null): array
    {
        $rows = [];

        foreach (array_unique([...array_keys($existing), ...array_keys($received)]) as $field) {
            $field = (string) $field;
            $hasBoth = array_key_exists($field, $existing) && array_key_exists($field, $received);

            $rows[] = [
                'field' => $field,
                'existing' => array_key_exists($field, $existing) ? self::display($existing[$field], $maxLength) : null,
                'received' => array_key_exists($field, $received) ? self::display($received[$field], $maxLength) : null,
                'differs' => $hasBoth && ! self::same($existing[$field], $received[$field]),
            ];
        }

        $rank = fn (array $row): int => match (true) {
            $row['field'] === 'updated_at' => 0,
            $row['field'] === 'created_at' => 1,
            $row['differs'] => 2,
            default => 3,
        };

        usort($rows, fn (array $a, array $b): int => [$rank($a), $a['field']] <=> [$rank($b), $b['field']]);

        return $rows;
    }

    public static function display(mixed $value, ?int $maxLength = null): string
    {
        $text = match (true) {
            $value === null => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_array($value), is_object($value) => (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR),
            default => (string) $value,
        };

        return $maxLength !== null ? Str::limit($text, $maxLength) : $text;
    }

    public static function same(mixed $a, mixed $b): bool
    {
        if (is_array($a) || is_array($b) || is_object($a) || is_object($b)) {
            return self::canonicalJson($a) === self::canonicalJson($b);
        }

        $normalise = function (mixed $value): ?string {
            if ($value === null) {
                return null;
            }

            $value = is_bool($value) ? ($value ? '1' : '0') : trim((string) $value);

            return match (strtolower($value)) {
                'true' => '1',
                'false' => '0',
                default => $value,
            };
        };

        [$a, $b] = [$normalise($a), $normalise($b)];

        if ($a !== null && $b !== null && is_numeric($a) && is_numeric($b)) {
            return (float) $a === (float) $b;
        }

        // "2026-09-20 05:19:23" (the database) and "2026-09-20 05:19:23.000"
        // (a device) are the same instant, not a change.
        if ($a !== null && $b !== null && self::looksLikeTimestamp($a) && self::looksLikeTimestamp($b)) {
            try {
                return Carbon::parse($a)->equalTo(Carbon::parse($b));
            } catch (Throwable) {
                // fall through to the plain comparison
            }
        }

        return $a === $b;
    }

    /**
     * JSON with object keys in a fixed order, so two arrays holding the same
     * data compare equal whatever order their keys were built in.
     */
    private static function canonicalJson(mixed $value): string
    {
        $sortKeys = function (mixed $value) use (&$sortKeys): mixed {
            if (is_object($value)) {
                $value = json_decode((string) json_encode($value), true) ?? [];
            }

            if (! is_array($value)) {
                return $value;
            }

            $value = array_map($sortKeys, $value);

            if (! array_is_list($value)) {
                ksort($value);
            }

            return $value;
        };

        return (string) json_encode($sortKeys($value), JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }

    private static function looksLikeTimestamp(string $value): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+-]\d{2}:?\d{2})?$/', $value) === 1;
    }
}
