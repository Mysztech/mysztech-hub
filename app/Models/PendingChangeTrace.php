<?php

namespace App\Models;

use App\Services\FieldComparison;
use Carbon\CarbonInterval;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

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
     * (meta.received). See FieldComparison for what counts as a difference.
     *
     * @return array<int, array{field: string, existing: ?string, received: ?string, differs: bool}>
     */
    public function comparisonRows(): array
    {
        return FieldComparison::rows(
            (array) ($this->meta['existing'] ?? []),
            (array) ($this->meta['received'] ?? []),
        );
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
