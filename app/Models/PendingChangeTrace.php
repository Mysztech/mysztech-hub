<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterval;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Diagnostic log of every change a POS device pushed to the server. Written
 * by PendingChangeTraceRecorder, read by the super-admin "Sync Change Traces"
 * pages. Not part of device sync itself.
 */
class PendingChangeTrace extends Model
{
    use HasUlids;

    public const UPDATED_AT = null;

    /** The change was applied as asked. */
    public const OUTCOME_APPLIED = 'applied';

    /** A "created" change hit a row that already existed and was applied as an update. */
    public const OUTCOME_CREATE_OVER_EXISTING = 'create_over_existing';

    /** A "created" change inserted a row that had been deleted before (a tombstone exists). */
    public const OUTCOME_RECREATED_AFTER_DELETE = 'recreated_after_delete';

    /** The server row was newer than the change, so the change was dropped and the row touched. */
    public const OUTCOME_STALE_IGNORED = 'stale_ignored';

    /** An "updated" change pointed at a row that does not exist. */
    public const OUTCOME_NOT_FOUND = 'not_found';

    /** A "deleted" change pointed at a row that was already gone. */
    public const OUTCOME_ALREADY_DELETED = 'already_deleted';

    /** A delete hit the deleted_models unique constraint (row was deleted before, then re-created). */
    public const OUTCOME_DUPLICATE_TOMBSTONE = 'duplicate_tombstone';

    /** The change was refused before touching the database (unknown model, not syncable, bad operation). */
    public const OUTCOME_REJECTED = 'rejected';

    /** The change threw. */
    public const OUTCOME_ERROR = 'error';

    /** The change succeeded but the whole batch then failed to commit. */
    public const OUTCOME_ROLLED_BACK = 'rolled_back';

    protected $fillable = [
        'id',
        'batch_id',
        'change_id',
        'model_name',
        'model_id',
        'operation',
        'outcome',
        'detail',
        'meta',
        'company_id',
        'user_id',
        'token_id',
        'token_name',
        'pos_device_id',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Side-by-side rows for checking a change against the row it hit: the
     * server row as it was (meta.existing) next to what the device sent
     * (meta.received). A field "differs" only when both sides have it and the
     * values are not equal once booleans and numbers are normalised, so a
     * device's "1" vs the database's true is not reported as a change.
     * Timestamps come first, then differing fields, then the rest.
     *
     * @return array<int, array{field: string, existing: ?string, received: ?string, differs: bool}>
     */
    public function comparisonRows(): array
    {
        $existing = (array) ($this->meta['existing'] ?? []);
        $received = (array) ($this->meta['received'] ?? []);

        $rows = [];

        foreach (array_unique([...array_keys($existing), ...array_keys($received)]) as $field) {
            $field = (string) $field;
            $hasBoth = array_key_exists($field, $existing) && array_key_exists($field, $received);

            $rows[] = [
                'field' => $field,
                'existing' => array_key_exists($field, $existing) ? self::displayValue($existing[$field]) : null,
                'received' => array_key_exists($field, $received) ? self::displayValue($received[$field]) : null,
                'differs' => $hasBoth && ! self::sameValue($existing[$field], $received[$field]),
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

    /**
     * How far the received change's updated_at was from the server row's, e.g.
     * "8h 12s older than the server row". Null when there is no such measurement.
     */
    public function staleForHumans(): ?string
    {
        $seconds = $this->meta['staleBySeconds'] ?? null;

        if (! is_numeric($seconds)) {
            return null;
        }

        if ((int) $seconds === 0) {
            return 'the same age as the server row';
        }

        $text = CarbonInterval::seconds(abs((int) $seconds))->cascade()->forHumans(['short' => true, 'parts' => 3]);

        return $seconds >= 0 ? "{$text} older than the server row" : "{$text} newer than the server row";
    }

    private static function displayValue(mixed $value): string
    {
        return match (true) {
            $value === null => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            default => (string) $value,
        };
    }

    private static function looksLikeTimestamp(string $value): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+-]\d{2}:?\d{2})?$/', $value) === 1;
    }

    private static function sameValue(mixed $a, mixed $b): bool
    {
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
     * @return array<string, string>
     */
    public static function outcomeLabels(): array
    {
        return [
            self::OUTCOME_APPLIED => 'Applied',
            self::OUTCOME_CREATE_OVER_EXISTING => 'Create over existing row',
            self::OUTCOME_RECREATED_AFTER_DELETE => 'Re-created after delete',
            self::OUTCOME_STALE_IGNORED => 'Stale (ignored, touched)',
            self::OUTCOME_NOT_FOUND => 'Update: row not found',
            self::OUTCOME_ALREADY_DELETED => 'Delete: already deleted',
            self::OUTCOME_DUPLICATE_TOMBSTONE => 'Delete: duplicate tombstone',
            self::OUTCOME_REJECTED => 'Rejected',
            self::OUTCOME_ERROR => 'Error',
            self::OUTCOME_ROLLED_BACK => 'Batch rolled back',
        ];
    }

    public static function outcomeColor(?string $outcome): string
    {
        return match ($outcome) {
            self::OUTCOME_APPLIED => 'success',
            self::OUTCOME_CREATE_OVER_EXISTING,
            self::OUTCOME_STALE_IGNORED,
            self::OUTCOME_NOT_FOUND,
            self::OUTCOME_ALREADY_DELETED => 'warning',
            self::OUTCOME_RECREATED_AFTER_DELETE,
            self::OUTCOME_DUPLICATE_TOMBSTONE => 'info',
            self::OUTCOME_REJECTED,
            self::OUTCOME_ERROR,
            self::OUTCOME_ROLLED_BACK => 'danger',
            default => 'gray',
        };
    }
}
