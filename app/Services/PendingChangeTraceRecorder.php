<?php

namespace App\Services;

use App\Models\PendingChangeTrace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Throwable;

/**
 * Collects one trace row per change processed by PendingChangesService and
 * writes them in a single insert once the batch is over.
 *
 * Rows are buffered and flushed *after* the batch's transaction ends. Writing
 * them inside it would lose exactly the traces that matter most: a batch that
 * fails and rolls back would roll its own trace back with it. Flushing is
 * best-effort -- a tracing failure is logged and never affects the sync.
 */
class PendingChangeTraceRecorder
{
    public readonly string $batchId;

    /** @var array<int, array<string, mixed>> */
    private array $rows = [];

    /** @var array<int, string> Model class per buffered row, for the tombstone lookup at flush. */
    private array $rowModelClasses = [];

    private ?string $batchFailure = null;

    private readonly \DateTimeInterface $startedAt;

    /** @var array<string, mixed> */
    private readonly array $requestContext;

    public function __construct(?Request $request = null, ?string $companyId = null)
    {
        $this->batchId = (string) Str::ulid();
        $this->startedAt = now();

        $user = $request?->user();
        $token = $user && method_exists($user, 'currentAccessToken') ? $user->currentAccessToken() : null;
        $token = $token instanceof PersonalAccessToken ? $token : null;

        $this->requestContext = [
            'company_id' => $companyId,
            'user_id' => $user?->getAuthIdentifier() !== null ? (string) $user->getAuthIdentifier() : null,
            'token_id' => $token?->getKey() !== null ? (string) $token->getKey() : null,
            'token_name' => $token?->name,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ];
    }

    public static function isEnabled(): bool
    {
        return (bool) config('data-sync.change_trace.enabled', true);
    }

    /**
     * Who/where the current batch came from, for including in log lines.
     *
     * @return array<string, mixed>
     */
    public function logContext(): array
    {
        return [
            'batchId' => $this->batchId,
            'userId' => $this->requestContext['user_id'],
            'tokenId' => $this->requestContext['token_id'],
            'tokenName' => $this->requestContext['token_name'],
            'ip' => $this->requestContext['ip_address'],
            'userAgent' => $this->requestContext['user_agent'],
        ];
    }

    /**
     * @param  array{id?: mixed, model_name?: mixed, model_id?: mixed, operation?: mixed}  $change
     * @param  array<string, mixed>  $meta
     */
    public function record(
        array $change,
        string $outcome,
        ?string $detail = null,
        array $meta = [],
        ?string $modelClass = null,
        ?string $posDeviceId = null,
    ): void {
        $this->rows[] = [
            'id' => (string) Str::ulid(),
            'batch_id' => $this->batchId,
            'change_id' => isset($change['id']) ? Str::limit((string) $change['id'], 250, '') : null,
            'model_name' => Str::limit((string) ($change['model_name'] ?? 'unknown'), 250, ''),
            'model_id' => Str::limit($this->stringify($change['model_id'] ?? ''), 250, ''),
            'operation' => Str::limit((string) ($change['operation'] ?? 'unknown'), 20, ''),
            'outcome' => $outcome,
            'detail' => $detail !== null ? Str::limit($detail, 2000) : null,
            'meta' => array_filter($meta, fn ($value) => $value !== null),
            'pos_device_id' => $posDeviceId !== null ? Str::limit($posDeviceId, 250, '') : null,
            // Written as a string: the query builder would drop the milliseconds.
            'created_at' => now()->format('Y-m-d H:i:s.v'),
        ] + $this->requestContext;

        $this->rowModelClasses[count($this->rows) - 1] = $modelClass ?? '';
    }

    /**
     * The batch did not commit (e.g. commit failed): every change that looked
     * successful was rolled back with it.
     */
    public function markBatchFailed(string $reason): void
    {
        $this->batchFailure = $reason;
    }

    public function flush(): void
    {
        if ($this->rows === []) {
            return;
        }

        $rows = $this->rows;
        $modelClasses = $this->rowModelClasses;
        $this->rows = [];
        $this->rowModelClasses = [];

        try {
            $rows = $this->flagRecreatedAfterDelete($rows, $modelClasses);
        } catch (Throwable $e) {
            Log::warning('Could not check pending change traces against deleted_models: '.$e->getMessage());
        }

        try {
            $payload = array_map(function (array $row): array {
                if ($this->batchFailure !== null && ! in_array($row['outcome'], [
                    PendingChangeTrace::OUTCOME_ERROR,
                    PendingChangeTrace::OUTCOME_REJECTED,
                ], true)) {
                    $row['meta']['original_outcome'] = $row['outcome'];
                    $row['outcome'] = PendingChangeTrace::OUTCOME_ROLLED_BACK;
                    $row['detail'] = Str::limit($this->batchFailure, 2000);
                }

                $row['meta'] = $row['meta'] === [] ? null : json_encode($row['meta'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);

                return $row;
            }, $rows);

            foreach (array_chunk($payload, 200) as $chunk) {
                PendingChangeTrace::query()->insert($chunk);
            }
        } catch (Throwable $e) {
            Log::warning('Could not write pending change traces: '.$e->getMessage(), [
                'batchId' => $this->batchId,
            ]);
        }
    }

    /**
     * A "created" change that inserted a brand-new row for an id that already
     * has a deleted_models tombstone means a deleted record was brought back
     * (typically a device replaying an old create). That is what later makes
     * the next delete collide on the tombstone's unique key.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, string>  $modelClasses
     * @return array<int, array<string, mixed>>
     */
    private function flagRecreatedAfterDelete(array $rows, array $modelClasses): array
    {
        $idsByClass = [];

        foreach ($rows as $index => $row) {
            if ($row['operation'] === 'created'
                && $row['outcome'] === PendingChangeTrace::OUTCOME_APPLIED
                && ($modelClasses[$index] ?? '') !== '') {
                $idsByClass[$modelClasses[$index]][] = $row['model_id'];
            }
        }

        foreach ($idsByClass as $class => $ids) {
            $tombstones = DB::table('deleted_models')
                ->where('model', $class)
                ->whereIn('key', array_unique($ids))
                // deleted_models.created_at only has one-second precision, so a
                // tombstone from the same second as this batch has to count.
                ->where('created_at', '<=', $this->startedAt)
                ->pluck('created_at', 'key');

            if ($tombstones->isEmpty()) {
                continue;
            }

            foreach ($rows as $index => $row) {
                if (($modelClasses[$index] ?? '') === $class
                    && $row['outcome'] === PendingChangeTrace::OUTCOME_APPLIED
                    && $row['operation'] === 'created'
                    && $tombstones->has($row['model_id'])) {
                    $rows[$index]['outcome'] = PendingChangeTrace::OUTCOME_RECREATED_AFTER_DELETE;
                    $rows[$index]['meta']['tombstone_created_at'] = (string) $tombstones->get($row['model_id']);
                }
            }
        }

        return $rows;
    }

    private function stringify(mixed $value): string
    {
        if (is_string($value) || is_numeric($value)) {
            return (string) $value;
        }

        return json_encode($value) ?: 'unknown';
    }
}
