<?php

namespace App\Services;

use App\Http\Controllers\Controller;
use App\Http\Requests\v1\PendingChangeSyncRequest;
use App\Models\PendingChangeTrace;
use App\Models\Receipt;
use Exception;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use ReflectionClass;
use Spatie\DeletedModels\Models\DeletedModel;
use Throwable;

class PendingChangesService extends Controller
{
    protected ?string $successMessage = null;

    protected ?string $haltMessage = null;

    protected array $changes = [];

    // Optional: Add hooks support through a callback system
    protected array $beforeProcessCallbacks = [];

    protected array $afterProcessCallbacks = [];

    /**
     * Cache of real boolean column names per table, populated once per table
     * for the lifetime of this request/service instance.
     */
    protected array $booleanColumnsCache = [];

    /**
     * Cache of all column names per table, populated once per table for the
     * lifetime of this request/service instance (see sanitizeData()).
     */
    protected array $tableColumnsCache = [];

    /**
     * Cache of isPivotModel() results per model class for the lifetime of
     * this request/service instance.
     */
    protected array $pivotModelCache = [];

    /**
     * The authenticated device's own company_id, resolved once per request
     * (see callerCompanyId()). False means "not resolved yet"; null means
     * "resolved, but there is no company" (e.g. an admin/console context).
     */
    protected string|false|null $cachedCallerCompanyId = false;

    /**
     * Records what happened to every change in the current batch for the
     * super-admin Sync Change Traces pages. Null when tracing is disabled or
     * outside processPendingChanges().
     */
    protected ?PendingChangeTraceRecorder $traceRecorder = null;

    /**
     * The change currently being processed (id/model_name/model_id/operation),
     * and what the handlers decided about it. Reset for every change; the
     * handlers call markOutcome() when the result is not a plain "applied".
     *
     * @var array<string, mixed>
     */
    protected array $currentChange = [];

    protected string $changeOutcome = PendingChangeTrace::OUTCOME_APPLIED;

    protected ?string $changeDetail = null;

    /** @var array<string, mixed> */
    protected array $changeMeta = [];

    /**
     * A device can send a timestamp that looks implausibly far in the
     * future relative to the server's clock if its own OS clock/timezone is
     * misconfigured -- comparing that against a genuinely recent server-side
     * edit would make isStaleChange() wrongly call the incoming change
     * "stale" and silently drop real data. Bound how much clock skew we're
     * willing to trust for a "stale" verdict; beyond this, fail open
     * (apply the change) rather than risk discarding it.
     */
    protected const MAX_TRUSTED_FUTURE_SKEW_MINUTES = 15;

    /**
     * Set a custom success message
     */
    public function setSuccessMessage(?string $message): self
    {
        $this->successMessage = $message;

        return $this;
    }

    /**
     * Set a custom halt message
     */
    public function setHaltMessage(?string $message): self
    {
        $this->haltMessage = $message;

        return $this;
    }

    /**
     * Register a callback to run before processing changes
     */
    public function beforeProcess(callable $callback): self
    {
        $this->beforeProcessCallbacks[] = $callback;

        return $this;
    }

    /**
     * Register a callback to run after processing changes
     */
    public function afterProcess(callable $callback): self
    {
        $this->afterProcessCallbacks[] = $callback;

        return $this;
    }

    /**
     * Run all registered callbacks for a specific hook
     */
    protected function runCallbacks(array $callbacks): void
    {
        foreach ($callbacks as $callback) {
            call_user_func($callback, $this->changes);
        }
    }

    /**
     * Filter out appended attributes from data before saving/updating
     */
    protected function filterAppendedAttributes(string $modelClass, array $data): array
    {
        try {
            // Create a temporary instance to access the appends property
            $modelInstance = new $modelClass;

            // Get the appends property using reflection since it's protected
            $appends = [];
            if (property_exists($modelInstance, 'appends')) {
                $reflection = new ReflectionClass($modelInstance);
                if ($reflection->hasProperty('appends')) {
                    $appendsProperty = $reflection->getProperty('appends');
                    $appendsProperty->setAccessible(true);
                    $appends = $appendsProperty->getValue($modelInstance) ?? [];
                }
            }

            // Remove any appended attributes from the data
            foreach ($appends as $appendedAttribute) {
                if (array_key_exists($appendedAttribute, $data)) {
                    unset($data[$appendedAttribute]);
                }
            }
        } catch (Exception $e) {
            // If we can't instantiate the model or access appends, just return original data
            Log::warning("Could not filter appended attributes for model {$modelClass}: ".$e->getMessage());
        }

        return $data;
    }

    /**
     * Sanitize data by removing columns that don't exist in the model/database
     * Only keeps columns that are fillable or exist in the database table
     */
    protected function sanitizeData(string $modelClass, array $data): array
    {
        try {
            // First, remove reserved/temporary attributes that should never be saved
            $reservedAttributes = ['_originalModel', '_shouldDelete'];
            foreach ($reservedAttributes as $reserved) {
                if (array_key_exists($reserved, $data)) {
                    unset($data[$reserved]);
                    // Log::debug("Filtered out reserved attribute '{$reserved}' from data");
                }
            }

            $modelInstance = new $modelClass;

            // Get fillable attributes
            $fillable = $modelInstance->getFillable();

            // If fillable is empty, the model might use guarded instead
            // In that case, get actual table columns from the database
            if (empty($fillable)) {
                $guarded = $modelInstance->getGuarded();

                // Get table name
                $tableName = $modelInstance->getTable();

                // Get all columns from the table, cached per table for the
                // lifetime of this batch instead of re-querying the schema
                // for every change against the same model.
                if (! array_key_exists($tableName, $this->tableColumnsCache)) {
                    $this->tableColumnsCache[$tableName] = DB::getSchemaBuilder()->getColumnListing($tableName);
                }

                $columns = $this->tableColumnsCache[$tableName];

                // If using guarded, filter out guarded columns
                if ($guarded !== ['*']) {
                    $allowedColumns = array_diff($columns, $guarded);
                } else {
                    // If guarded is ['*'], only allow the primary key and timestamps
                    $allowedColumns = [
                        $modelInstance->getKeyName(),
                        $modelInstance::CREATED_AT,
                        $modelInstance::UPDATED_AT,
                    ];
                }
            } else {
                // Use fillable attributes
                $allowedColumns = $fillable;

                // Also allow primary key and timestamps if they're in the data
                $allowedColumns[] = $modelInstance->getKeyName();
                if ($modelInstance->timestamps) {
                    $allowedColumns[] = $modelInstance::CREATED_AT;
                    $allowedColumns[] = $modelInstance::UPDATED_AT;
                }
            }

            // Filter data to only include allowed columns
            $sanitizedData = [];
            foreach ($data as $key => $value) {
                if (in_array($key, $allowedColumns)) {
                    $sanitizedData[$key] = $value;
                } else {
                    // Log::debug("Filtered out column '{$key}' from {$modelClass} as it doesn't exist or isn't fillable");
                }
            }

            return $sanitizedData;
        } catch (Exception $e) {
            // If we can't sanitize, log warning and return original data
            Log::warning("Could not sanitize data for model {$modelClass}: ".$e->getMessage());

            return $data;
        }
    }

    /**
     * Coerce values destined for real boolean columns into real PHP booleans.
     *
     * The mobile app sends booleans as plain 1/0 (ints or numeric strings).
     * Postgres has no implicit or assignment cast from integer to boolean, and
     * this connection runs with PDO::ATTR_EMULATE_PREPARES enabled (see
     * config/database.php -- needed for connection poolers), which makes PDO
     * embed int-bound values as bare unquoted numeric literals, failing with
     * "column ... is of type boolean but expression is of type integer".
     *
     * A real PHP bool is the right thing to hand over: App\Database\PostgresConnection
     * binds it as a quoted 'true'/'false' literal that Postgres accepts, and other
     * drivers turn it into 0/1.
     *
     * Do NOT convert to the strings 'true'/'false' here. A model with a boolean cast
     * decides whether an attribute changed by casting old and new with (bool), and
     * (bool) 'false' is true. A true -> false change sent as 'false' was treated as
     * "no change" and silently left out of the UPDATE, so devices could never clear
     * flags such as PredefinedOrder.is_occupied.
     */
    protected function normalizeBooleanColumns(string $modelClass, array $data): array
    {
        if (empty($data)) {
            return $data;
        }

        try {
            $modelInstance = new $modelClass;
            $connection = $modelInstance->getConnection();
            $tableName = $modelInstance->getTable();

            if (! array_key_exists($tableName, $this->booleanColumnsCache)) {
                $booleanColumns = [];

                foreach ($connection->getSchemaBuilder()->getColumns($tableName) as $column) {
                    if (in_array(strtolower($column['type_name']), ['bool', 'boolean'], true)) {
                        $booleanColumns[] = $column['name'];
                    }
                }

                $this->booleanColumnsCache[$tableName] = $booleanColumns;
            }

            foreach ($this->booleanColumnsCache[$tableName] as $column) {
                if (! array_key_exists($column, $data) || $data[$column] === null) {
                    continue;
                }

                $data[$column] = filter_var($data[$column], FILTER_VALIDATE_BOOLEAN);
            }
        } catch (Exception $e) {
            // If we can't inspect the schema, log a warning and leave the
            // data untouched rather than failing the whole change.
            Log::warning("Could not normalize boolean columns for model {$modelClass}: ".$e->getMessage());
        }

        return $data;
    }

    /**
     * Halts the processing of pending changes
     */
    protected function halt(): void
    {
        throw new Halt;
    }

    /**
     * Process an array of changes from the mobile app to the server.
     *
     * @return JsonResponse
     */
    public function processPendingChanges(PendingChangeSyncRequest $request)
    {
        $changes = $request->validated()['changes'] ?? [];
        $this->changes = $changes;
        $this->traceRecorder = $this->makeTraceRecorder($request);

        try {
            [$processedChanges, $errors] = DB::transaction(function () use ($changes) {
                $this->runCallbacks($this->beforeProcessCallbacks);

                $processedChanges = [];
                $errors = [];

                foreach ($changes as $index => $change) {
                    $modelClass = null;
                    $traceData = [];

                    $this->currentChange = [
                        'id' => $change['id'] ?? null,
                        'model_name' => $change['model_name'] ?? null,
                        'model_id' => $change['model_id'] ?? null,
                        'operation' => $change['operation'] ?? null,
                    ];
                    $this->changeOutcome = PendingChangeTrace::OUTCOME_APPLIED;
                    $this->changeDetail = null;
                    $this->changeMeta = [];

                    try {
                        $id = $change['id'];
                        $modelName = $change['model_name'];
                        $modelId = $change['model_id'];
                        $operation = $change['operation'];
                        $data = $change['data'];

                        $attributes = json_decode($data, true);

                        // Recursively decode any JSON strings within the data if attributes is an array
                        if (is_array($attributes)) {
                            $attributes = $this->decodeNestedJsonFields($attributes);
                        } else {
                            // If json_decode returned null, use an empty array instead
                            $attributes = [];
                        }

                        $data = $attributes;
                        $traceData = $data;

                        // Get the fully qualified model class name
                        $modelClass = $this->getModelClass($modelName);

                        if (! class_exists($modelClass)) {
                            $errors[] = [
                                'id' => $id,
                                'model_name' => $modelName,
                                'model_id' => $modelId,
                                'operation' => $operation,
                                'error' => "Model {$modelName} not found",
                            ];
                            $this->traceChange($change, PendingChangeTrace::OUTCOME_REJECTED, "Model {$modelName} not found", [], $modelClass, $traceData);

                            continue;
                        }

                        if (! $this->isSyncableModel($modelClass)) {
                            Log::warning('Rejected pending change for non-syncable model', [
                                'modelName' => $modelName,
                                'modelClass' => $modelClass,
                                'operation' => $operation,
                            ]);

                            $errors[] = [
                                'id' => $id,
                                'model_name' => $modelName,
                                'model_id' => $modelId,
                                'operation' => $operation,
                                'error' => "Model {$modelName} is not allowed to be synced",
                            ];
                            $this->traceChange($change, PendingChangeTrace::OUTCOME_REJECTED, "Model {$modelName} is not allowed to be synced", [], $modelClass, $traceData);

                            continue;
                        }

<<<<<<< HEAD
                        $result = null;
                        switch ($operation) {
                            case 'created':
                                $result = $this->handleCreate($modelClass, $data, $modelId);
                                break;
                            case 'updated':
                                $result = $this->handleUpdate($modelClass, $modelId, $data);
                                break;
                            case 'deleted':
                                $result = $this->handleDelete($modelClass, $modelId);
                                break;
                            default:
                                $errors[] = [
                                    'id' => $id,
                                    'model_name' => $modelName,
                                    'model_id' => $modelId,
                                    'operation' => $operation,
                                    'error' => "Unknown operation: {$operation}",
                                ];
                                break;
                        }

=======
                        if (! in_array($operation, ['created', 'updated', 'deleted'], true)) {
                            $errors[] = [
                                'id' => $id,
                                'model_name' => $modelName,
                                'model_id' => $modelId,
                                'operation' => $operation,
                                'error' => "Unknown operation: {$operation}",
                            ];
                            $this->traceChange($change, PendingChangeTrace::OUTCOME_REJECTED, "Unknown operation: {$operation}", [], $modelClass, $traceData);

                            continue;
                        }

                        // Run each change in its own nested transaction (a SAVEPOINT on
                        // Postgres/MySQL) so a single failing change only rolls back its
                        // own statements instead of poisoning the whole batch. Postgres
                        // aborts the entire transaction on any statement error and rejects
                        // every subsequent query until rollback, unlike MySQL.
                        $result = DB::transaction(function () use ($operation, $modelClass, $data, $modelId) {
                            switch ($operation) {
                                case 'created':
                                    return $this->handleCreate($modelClass, $data, $modelId);
                                case 'updated':
                                    return $this->handleUpdate($modelClass, $modelId, $data);
                                case 'deleted':
                                    return $this->handleDelete($modelClass, $modelId, $data);
                            }
                        });

                        $this->traceChange($change, $this->changeOutcome, $this->changeDetail, $this->changeMeta, $modelClass, $traceData);

>>>>>>> fb140a70441cc55547783a88dd6b5fc82f59026c
                        if ($result !== false) {
                            $processedChange = [
                                'id' => $id,
                                'model_name' => $modelName,
                                'model_id' => $modelId,
                                'operation' => $operation,
                            ];

                            // A receipt is created at payment time. Return its signed public URL
                            // immediately so the POS payment-success screen can render a QR code.
                            if ($result instanceof Receipt) {
                                $processedChange['digital_receipt_url'] = $result->digitalReceiptUrl();
                            }

                            $processedChanges[] = $processedChange;
                        }
                    } catch (Throwable $e) {
                        // Catch Throwable (not just Exception) so PHP errors (TypeError,
                        // Error, ArgumentCountError, etc.) thrown deep inside handleCreate/
                        // handleUpdate/handleDelete are attributed to this specific change
                        // instead of escaping the loop and falling into the generic
                        // "id: null, model_name: unknown" handler further down.
                        Log::error('Error processing pending change: '.$e->getMessage(), [
                            'id' => $change['id'] ?? null,
                            'modelName' => $change['model_name'] ?? 'unknown',
                            'modelId' => $change['model_id'] ?? 0,
                            'operation' => $change['operation'] ?? 'unknown',
                        ]);

                        // Add failed change to errors array with consistent structure
                        $errors[] = [
                            'id' => $change['id'] ?? null,
                            'model_name' => $change['model_name'] ?? 'unknown',
                            'model_id' => $change['model_id'] ?? 0,
                            'operation' => $change['operation'] ?? 'unknown',
                            'error' => $e->getMessage(),
                        ];
                        $this->traceChange($change, PendingChangeTrace::OUTCOME_ERROR, $e->getMessage(), [], $modelClass, $traceData);
                    }
                }

                return [$processedChanges, $errors];
            });

            // Run after-process hooks outside the transaction: they fire once
            // real work has already succeeded and committed, so a failure in
            // one (e.g. a notification side effect) must not be able to roll
            // back changes that already persisted. Only the per-change
            // SAVEPOINTs protected individual changes from each other before
            // this; nothing protected the whole batch's commit from a hook
            // that throws after the loop.
            try {
                $this->runCallbacks($this->afterProcessCallbacks);
            } catch (Throwable $e) {
                Log::error('afterProcess callback failed after pending changes were already committed: '.$e->getMessage(), [
                    'exception' => $e,
                ]);
            }

            $message = empty($errors)
                ? ($this->successMessage ?? 'Successfully processed '.count($processedChanges).' changes')
                : 'Processed with some errors';

            return $this->return_api(
                empty($errors),
                empty($errors) ? Response::HTTP_OK : Response::HTTP_PARTIAL_CONTENT,
                $message,
                [
                    'processed' => $processedChanges,
                    'errors' => $errors,
                ],
                null
            );
        } catch (Halt $halt) {
            // Create a generic error entry with consistent structure
            $errorEntry = [
                'id' => null,
                'model_name' => 'unknown',
                'model_id' => 0,
                'operation' => 'unknown',
                'error' => $this->haltMessage ?? 'Operation was halted',
            ];

            return $this->return_api(
                false,
                Response::HTTP_INTERNAL_SERVER_ERROR,
                'Process halted',
                [
                    'processed' => [],
                    'errors' => [$errorEntry],
                ],
                null
            );
        } catch (Throwable $th) {
            // Reaching here means the exception escaped every per-change
            // try/catch inside the loop (those log their own context) --
            // it happened outside a single change's scope, e.g. during the
            // outer transaction's own commit/rollback. Without this, that
            // class of failure left zero trace in the logs.
            Log::error('Unhandled error in processPendingChanges: '.$th->getMessage(), [
                'exception' => $th,
            ]);

            $this->traceRecorder?->markBatchFailed('Batch did not commit: '.$th->getMessage());

            // Create a generic error entry with consistent structure
            $errorEntry = [
                'id' => null,
                'model_name' => 'unknown',
                'model_id' => 0,
                'operation' => 'unknown',
                'error' => $th->getMessage(),
            ];

            return $this->return_api(
                false,
                Response::HTTP_INTERNAL_SERVER_ERROR,
                'An error occurred',
                [
                    'processed' => [],
                    'errors' => [$errorEntry],
                ],
                null
            );
        } finally {
            // Written after the batch's transaction has ended (committed or
            // rolled back) so a failed batch can't roll its own trace back.
            $this->traceRecorder?->flush();
            $this->traceRecorder = null;
        }
    }

    protected function makeTraceRecorder(PendingChangeSyncRequest $request): ?PendingChangeTraceRecorder
    {
        if (! PendingChangeTraceRecorder::isEnabled()) {
            return null;
        }

        try {
            return new PendingChangeTraceRecorder($request, $this->callerCompanyId());
        } catch (Throwable $e) {
            Log::warning('Could not start pending change tracing: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Hand one change's result to the trace recorder. Never throws: tracing
     * must not be able to fail a sync.
     *
     * @param  array<string, mixed>  $change  The raw change as sent by the device.
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $data  The decoded change payload.
     */
    protected function traceChange(
        array $change,
        string $outcome,
        ?string $detail = null,
        array $meta = [],
        ?string $modelClass = null,
        array $data = [],
    ): void {
        if ($this->traceRecorder === null) {
            return;
        }

        try {
            $posDeviceId = $data['pos_device_id'] ?? $meta['modelPosDeviceId'] ?? null;

            // Keep what the device actually sent whenever something other than a
            // plain apply happened, so the outcome can be checked against it later.
            if ($data !== [] && ($outcome !== PendingChangeTrace::OUTCOME_APPLIED || $this->keepsAppliedPayload($modelClass))) {
                $meta['received'] = $this->snapshot($data);
            }

            $this->traceRecorder->record(
                $change,
                $outcome,
                $detail,
                $meta,
                $modelClass,
                is_scalar($posDeviceId) ? (string) $posDeviceId : null,
            );
        } catch (Throwable $e) {
            Log::warning('Could not record pending change trace: '.$e->getMessage());
        }
    }

    /**
     * Let a handler say that the current change ended as something other than
     * a plain "applied" (stale, not found, duplicate tombstone, ...).
     *
     * @param  array<string, mixed>  $meta
     */
    protected function markOutcome(string $outcome, ?string $detail = null, array $meta = []): void
    {
        $this->changeOutcome = $outcome;
        $this->changeDetail = $detail;
        $this->changeMeta = array_merge($this->changeMeta, $meta);
    }

    /**
     * A change was dropped because the server row is newer. Records it on the
     * trace and logs it with enough context to tell which device sent what:
     * the batch/change ids, the sending user/token/IP, both updated_at values
     * and which fields actually differ. The multi-device "cross printing"
     * case shows up as two different pos_device_ids on the same row.
     *
     * @param  array<string, mixed>  $data
     */
    protected function noteStaleChange(string $message, string $modelClass, mixed $modelId, Model $model, array $data): void
    {
        $context = $this->conflictContext($model, $data);

        // The row as it is before touch() bumps its updated_at.
        $this->markOutcome(PendingChangeTrace::OUTCOME_STALE_IGNORED, null, $context + $this->existingRowMeta($model));

        Log::info($message, [
            'modelClass' => $modelClass,
            'modelId' => $modelId,
        ] + $context + ($this->traceRecorder?->logContext() ?? []));
    }

    /**
     * What the incoming change looked like next to the row it hit.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function conflictContext(Model $model, array $data): array
    {
        $updatedAtColumn = $model->getUpdatedAtColumn();
        $currentUpdatedAt = $model->usesTimestamps() ? $model->{$updatedAtColumn} : null;
        $incomingUpdatedAt = $data[$updatedAtColumn] ?? null;

        $staleBySeconds = null;

        if ($currentUpdatedAt && $incomingUpdatedAt) {
            try {
                // Positive: the server row is this many seconds newer than the change.
                $staleBySeconds = (int) round(Carbon::parse($incomingUpdatedAt)->diffInSeconds(Carbon::parse($currentUpdatedAt), false));
            } catch (Throwable $e) {
                $staleBySeconds = null;
            }
        }

        $context = [
            'changeId' => $this->currentChange['id'] ?? null,
            'operation' => $this->currentChange['operation'] ?? null,
            'currentUpdatedAt' => $currentUpdatedAt ? Carbon::parse($currentUpdatedAt)->toDateTimeString() : null,
            'incomingUpdatedAt' => is_scalar($incomingUpdatedAt) ? (string) $incomingUpdatedAt : null,
            'staleBySeconds' => $staleBySeconds,
            'timezoneHint' => $this->timezoneOffsetHint($staleBySeconds),
            'modelPosDeviceId' => $model->getAttribute('pos_device_id'),
            'incomingPosDeviceId' => $data['pos_device_id'] ?? null,
            'changedFields' => $this->changedFields($model, $data),
        ];

        return array_filter($context, fn ($value) => $value !== null && $value !== []);
    }

    /**
     * Whether applied changes to this model keep the payload the device sent
     * (config data-sync.change_trace.payload_models).
     */
    protected function keepsAppliedPayload(?string $modelClass): bool
    {
        $models = (array) config('data-sync.change_trace.payload_models', []);

        return $modelClass !== null && (in_array('*', $models, true) || in_array($modelClass, $models, true));
    }

    /**
     * For payload_models, keep the row as it is right before an applied
     * update or delete, so the trace shows what the change turned it from.
     */
    protected function rememberRowBeforeChange(string $modelClass, Model $model): void
    {
        if ($this->traceRecorder !== null && $this->keepsAppliedPayload($modelClass)) {
            $this->changeMeta['existing'] = $this->snapshot($model->getAttributes());
        }
    }

    /**
     * @return array{existing: array<string, mixed>}
     */
    protected function existingRowMeta(Model $model): array
    {
        return ['existing' => $this->snapshot($model->getAttributes())];
    }

    /**
     * A bounded copy of a row/payload for the trace: long values are cut,
     * nested values become JSON text, the field count is capped and anything
     * that looks like a credential is masked. It is diagnostic evidence, not
     * a backup.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected function snapshot(array $attributes): array
    {
        $snapshot = [];

        foreach ($attributes as $key => $value) {
            if (count($snapshot) >= 80) {
                $snapshot['…'] = 'more fields omitted';

                break;
            }

            if (in_array($key, (array) config('data-sync.change_trace.omit_fields', []), true)) {
                $snapshot[$key] = '(omitted)';

                continue;
            }

            if (preg_match('/(password|passcode|secret|token|api_key|(^|_)pin$)/i', (string) $key) === 1) {
                $snapshot[$key] = '••••••••';

                continue;
            }

            if ($value instanceof \DateTimeInterface) {
                $value = $value->format('Y-m-d H:i:s');
            } elseif (is_array($value) || is_object($value)) {
                $value = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
            }

            $snapshot[$key] = is_string($value) ? Str::limit($value, 1000) : $value;
        }

        return $snapshot;
    }

    /**
     * updated_at travels as a naive "Y-m-d H:i:s" string with no timezone. A
     * device that stamps it in a different timezone than the server (UTC vs
     * Asia/Kuala_Lumpur, say) makes every change look older or newer by exactly
     * that offset. Genuine concurrent edits are seconds or minutes apart, so a
     * gap of an hour or more that sits on a whole half-hour is worth a hint.
     */
    protected function timezoneOffsetHint(?int $staleBySeconds): ?string
    {
        if ($staleBySeconds === null || abs($staleBySeconds) < 3600) {
            return null;
        }

        $halfHours = (int) round(abs($staleBySeconds) / 1800);

        if (abs(abs($staleBySeconds) - $halfHours * 1800) > 600) {
            return null;
        }

        return sprintf(
            'The gap is about %sh, a whole timezone offset: the device probably stamped updated_at in a different timezone than the server (%s).',
            rtrim(rtrim(number_format($halfHours / 2, 1), '0'), '.'),
            config('app.timezone'),
        );
    }

    /**
     * Fields in the incoming payload whose value differs from the row's
     * current value, as {field: {current, incoming}}. Large/array columns
     * (e.g. print_data) and timestamps are left out.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, array{current: string, incoming: string}>
     */
    protected function changedFields(Model $model, array $data): array
    {
        $skip = ['print_data', 'created_at', 'updated_at', $model->getKeyName()];
        $normalize = function (mixed $value): ?string {
            if (is_bool($value)) {
                return $value ? '1' : '0';
            }

            if ($value instanceof \DateTimeInterface) {
                return $value->format('Y-m-d H:i:s');
            }

            if (! is_scalar($value)) {
                return null;
            }

            return match (strtolower((string) $value)) {
                'true' => '1',
                'false' => '0',
                default => Str::limit((string) $value, 80),
            };
        };

        $changed = [];

        foreach ($data as $field => $incoming) {
            if (in_array($field, $skip, true) || ! array_key_exists($field, $model->getAttributes())) {
                continue;
            }

            $current = $normalize($model->getAttribute($field));
            $incoming = $normalize($incoming);

            if ($current === null || $incoming === null || $current === $incoming) {
                continue;
            }

            $changed[$field] = ['current' => $current, 'incoming' => $incoming];

            if (count($changed) >= 15) {
                break;
            }
        }

        return $changed;
    }

    protected function getModelClass($modelName)
    {
        // If the model name already has a namespace, use it as is
        if (Str::contains($modelName, '\\')) {
            return $modelName;
        }

        // Otherwise, assume it's in the App\Models namespace
        return 'App\\Models\\'.$modelName;
    }

    /**
     * model_name is client-supplied, and getModelClass() will resolve any
     * fully-qualified class name verbatim if it contains a backslash --
     * without this check, an authenticated device could target any Eloquent
     * model (not just ones meant for POS sync) limited only by that model's
     * own $fillable. Only models explicitly listed in
     * config('data-sync.syncable_models') may be created/updated/deleted
     * through this endpoint.
     */
    protected function isSyncableModel(string $modelClass): bool
    {
        return in_array($modelClass, config('data-sync.syncable_models', []), true);
    }

    /**
     * The authenticated device's own company_id, resolved once and cached
     * for the lifetime of this batch. Mirrors how App\Models\Scopes\
     * CompanyScope derives tenant context, since every lookup in this
     * service runs withoutGlobalScopes() and so doesn't get that scope's
     * protection for free.
     */
    protected function callerCompanyId(): ?string
    {
        if ($this->cachedCallerCompanyId === false) {
            $user = auth()->user();
            $staff = $user?->staff()->withoutGlobalScopes()->first();
            $this->cachedCallerCompanyId = $staff?->company_id;
        }

        return $this->cachedCallerCompanyId;
    }

    /**
     * Verify a resolved model belongs to the authenticated device's own
     * company before a create/update/delete is allowed to touch it.
     *
     * Every lookup in this service (findExistingModelForUpdate,
     * findExistingModelForCreate, findPivotModel, and handleDelete's direct
     * find()) runs withoutGlobalScopes(), which intentionally bypasses
     * CompanyScope -- so without this check, a valid Sanctum token from any
     * company could resolve, and then mutate, a record belonging to a
     * different company as long as it guessed/observed that record's id.
     *
     * Only covers models with a direct `company_id` column/attribute --
     * models scoped only through an outlet/staff/shift relationship (e.g.
     * Receipt) aren't covered by this particular guard.
     */
    protected function assertOwnedByCallerCompany(Model $model): void
    {
        if (! array_key_exists('company_id', $model->getAttributes())) {
            return;
        }

        $user = auth()->user();

        if (! $user || $user->isAdmin()) {
            return;
        }

        $callerCompanyId = $this->callerCompanyId();

        if ($callerCompanyId === null || (string) $model->company_id !== (string) $callerCompanyId) {
            throw new \RuntimeException(sprintf(
                'Refusing to sync %s (id: %s): does not belong to the authenticated company',
                get_class($model),
                $model->getKey() ?? 'n/a'
            ));
        }
    }

    /**
     * If the payload is setting company_id, force it to the authenticated
     * device's own company rather than trusting the client -- otherwise a
     * device could create a new record under, or move an existing one to, a
     * company other than its own.
     */
    protected function enforceCallerCompanyId(array $data): array
    {
        if (! array_key_exists('company_id', $data)) {
            return $data;
        }

        $user = auth()->user();

        if (! $user || $user->isAdmin()) {
            return $data;
        }

        $callerCompanyId = $this->callerCompanyId();

        if ($callerCompanyId !== null) {
            $data['company_id'] = $callerCompanyId;
        }

        return $data;
    }

    /**
     * Hook method to find existing model for create operation
     * Checks if the model has a custom findExistingForCreate method
     *
     * @param  string  $modelClass
     * @param  array  $data
     * @param  mixed  $modelId
     * @return Model|null
     */
    protected function findExistingModelForCreate($modelClass, $data, $modelId = null)
    {
        // Check if the model has a custom finder method
        if (method_exists($modelClass, 'findExistingForCreate')) {
            return $modelClass::findExistingForCreate($data, $modelId);
        }

        // Default behavior: find by primary key
        if ($modelId !== null) {
            return $modelClass::withoutGlobalScopes()->where('id', $modelId)->first();
        }

        return null;
    }

    /**
     * Hook method to find existing model for update operation
     * Checks if the model has a custom findExistingForUpdate method
     *
     * @param  string  $modelClass
     * @param  mixed  $modelId
     * @param  array  $data
     * @return Model|null
     */
    protected function findExistingModelForUpdate($modelClass, $modelId, $data)
    {
        // Check if the model has a custom finder method
        if (method_exists($modelClass, 'findExistingForUpdate')) {
            return $modelClass::findExistingForUpdate($modelId, $data);
        }

        // Default behavior: find by primary key
        return $modelClass::withoutGlobalScopes()->find($modelId);
    }

    /**
     * Determine whether an incoming change is older than the record already
     * persisted, so an out-of-order/stale sync doesn't clobber newer data
     * (e.g. a queued offline change arriving after the row was updated elsewhere).
     */
    protected function isStaleChange(Model $model, array $data): bool
    {
        if (! $model->exists || ! $model->usesTimestamps()) {
            return false;
        }

        $updatedAtColumn = $model->getUpdatedAtColumn();
        $currentUpdatedAt = $model->{$updatedAtColumn};

        if (! $currentUpdatedAt || ! isset($data[$updatedAtColumn])) {
            return false;
        }

        try {
            $incomingUpdatedAt = Carbon::parse($data[$updatedAtColumn]);
        } catch (Exception $e) {
            return false;
        }

        // The mobile app sends updated_at as a naive "yyyy-MM-dd HH:mm:ss"
        // string with no timezone offset (DateTimeUtils.getDateTimeFormat()),
        // so Carbon::parse() interprets it using the app's configured
        // timezone -- correct only if the device's own OS clock/timezone
        // agrees with that. A device with a wrong clock/timezone can write a
        // timestamp that looks like it's from the future. That's dangerous
        // on both sides of this comparison: an implausible *incoming* value
        // would make a genuinely-newer edit look older than it is, and an
        // implausible value already sitting in `$currentUpdatedAt` from an
        // earlier bad write would make every future legitimate edit compare
        // as "older" than it forever, permanently blocking updates to that
        // record. Refuse to trust the comparison once either side looks
        // implausibly ahead of the server's own clock -- applying the
        // change (fail open) is safer than discarding it, or getting stuck
        // never applying anything, on the strength of an untrustworthy clock.
        $now = Carbon::now();
        $incomingSkewMinutes = $now->diffInMinutes($incomingUpdatedAt, false);
        $currentSkewMinutes = $now->diffInMinutes($currentUpdatedAt, false);

        if ($incomingSkewMinutes > self::MAX_TRUSTED_FUTURE_SKEW_MINUTES
            || $currentSkewMinutes > self::MAX_TRUSTED_FUTURE_SKEW_MINUTES) {
            Log::warning('Ignoring implausible future updated_at while checking staleness, applying change', [
                'modelClass' => get_class($model),
                'currentUpdatedAt' => $currentUpdatedAt->toDateTimeString(),
                'incomingUpdatedAt' => $incomingUpdatedAt->toDateTimeString(),
                'incomingSkewMinutes' => $incomingSkewMinutes,
                'currentSkewMinutes' => $currentSkewMinutes,
            ]);

            return false;
        }

        return $currentUpdatedAt->greaterThan($incomingUpdatedAt);
    }

    protected function handleCreate($modelClass, $data, $modelId = null)
    {
        try {
            // Filter out appended attributes before processing
            $data = $this->filterAppendedAttributes($modelClass, $data);

            // Sanitize data to only include columns that exist in the database/model
            $data = $this->sanitizeData($modelClass, $data);

            // Coerce 1/0 sent for real boolean columns into a value the active
            // DB driver can store (see normalizeBooleanColumns() docblock)
            $data = $this->normalizeBooleanColumns($modelClass, $data);

            // Don't trust a client-supplied company_id -- pin it to the
            // authenticated device's own company so a create can't be used
            // to plant a record under (or move one to) another tenant.
            $data = $this->enforceCallerCompanyId($data);

            if ($this->isPivotModel($modelClass)) {
                // Pivot models have no natural single-column id, so model_id is
                // not used here -- match the existing record by the foreign key
                // columns present in the payload instead (see findPivotModel()).
                $existingModel = $this->findPivotModel($modelClass, $data);

                if ($existingModel) {
                    $this->assertOwnedByCallerCompany($existingModel);

                    if ($this->isStaleChange($existingModel, $data)) {
                        $this->noteStaleChange('Ignoring stale pending create; touching record to notify devices of the newer data', $modelClass, $modelId, $existingModel, $data);

                        $existingModel->touch();

                        return $existingModel;
                    }

                    // If it exists, update it with all data including extra attributes
                    // This will automatically update the updated_at timestamp if the model uses timestamps
                    $this->markOutcome(PendingChangeTrace::OUTCOME_CREATE_OVER_EXISTING, null, $this->conflictContext($existingModel, $data) + $this->existingRowMeta($existingModel));
                    $existingModel->update($data);

                    return $existingModel;
                } else {
                    // If it doesn't exist, create it with all data
                    // This will automatically set created_at and updated_at if the model uses timestamps
                    return $modelClass::withoutGlobalScopes()->create($data);
                }
            } else {

                // Regular model with primary key
                // Use hook method to find existing model
                $existingModel = $this->findExistingModelForCreate($modelClass, $data, $modelId);

                if (! $existingModel) {
                    // A missing/empty model_id would otherwise silently insert
                    // a row with id = '' on ULID-keyed tables instead of
                    // failing with a clear, attributable error.
                    if ($modelId === null || $modelId === '') {
                        throw new \RuntimeException(sprintf('Cannot create %s: model_id is missing or empty', $modelClass));
                    }

                    // Create new model with explicit data
                    // Use array_merge with $data first so $modelId takes precedence
                    $newData = array_merge($data, ['id' => $modelId]);
                    $newModel = new $modelClass($newData);

                    try {
                        // Own SAVEPOINT: on Postgres a failed INSERT aborts the
                        // surrounding transaction, so it must be rolled back
                        // before we can run the lookup below.
                        DB::transaction(fn () => $newModel->save());

                        return $newModel;
                    } catch (UniqueConstraintViolationException $e) {
                        // The same create was applied concurrently (e.g. the
                        // device retried a request that was still in flight):
                        // both lookups above found nothing, and the other one
                        // committed first. The row exists now, so fall through
                        // and apply this create over it like any other replay.
                        $existingModel = $this->findExistingModelForCreate($modelClass, $data, $modelId);

                        if (! $existingModel) {
                            throw $e;
                        }
                    }
                }

                $this->assertOwnedByCallerCompany($existingModel);

                if ($this->isStaleChange($existingModel, $data)) {
                    $this->noteStaleChange('Ignoring stale pending create; touching record to notify devices of the newer data', $modelClass, $modelId, $existingModel, $data);

                    $existingModel->touch();

                    return $existingModel;
                }

                // Update existing model
                $this->markOutcome(PendingChangeTrace::OUTCOME_CREATE_OVER_EXISTING, null, $this->conflictContext($existingModel, $data) + $this->existingRowMeta($existingModel));
                $existingModel->fill($data);
                $existingModel->save();

                return $existingModel;
            }
        } catch (Throwable $e) {
            // Catch Throwable, not just Exception -- a PHP Error (TypeError, Error,
            // ArgumentCountError, etc.) here would otherwise skip this log entirely
            // and escape uncaught up to the generic outer handler.
            Log::error('Error in handleCreate: '.$e->getMessage(), [
                'modelClass' => $modelClass,
                'modelId' => $modelId,
                'data' => $data,
            ]);

            // Wrap with the model and id so the sync response is self-explanatory
            // even if this escapes to the generic outer error handler instead of
            // being attributed to this specific change.
            throw new \RuntimeException(
                sprintf('Failed to create %s (id: %s): %s', $modelClass, $this->describeModelId($modelId), $e->getMessage()),
                0,
                $e
            );
        }
    }

    protected function isPivotModel($modelClass)
    {
        // Instantiating the model class is cheap in isolation, but this is
        // called multiple times per change across handleCreate/Update/Delete
        // -- cache the verdict per class for the lifetime of the batch.
        if (array_key_exists($modelClass, $this->pivotModelCache)) {
            return $this->pivotModelCache[$modelClass];
        }

        // Check if the model is a pivot model by checking if it extends the Pivot class
        // or has specific pivot model characteristics
        $model = new $modelClass;

        // Check if it's a direct instance of Pivot
        if ($model instanceof Pivot) {
            return $this->pivotModelCache[$modelClass] = true;
        }

        // Check if it has the isPivot property set to true
        if (property_exists($model, 'isPivot') && $model->isPivot) {
            return $this->pivotModelCache[$modelClass] = true;
        }

        return $this->pivotModelCache[$modelClass] = false;
    }

    /**
     * Locate a pivot record by the foreign key columns present in the
     * payload. Pivot models (item_tax, category_discount, etc.) have no
     * natural single-column id -- the mobile app's model_id for them is just
     * an opaque composite-key string used to correlate a row's own create
     * and delete on the client, never a lookup key the server understands --
     * so the server always identifies the row from the `_id`-suffixed columns
     * in `data` instead.
     */
    protected function findPivotModel($modelClass, array $data, bool $lockForUpdate = false)
    {
        $query = $modelClass::withoutGlobalScopes();

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $foreignKeyPattern = '/_id$/';
        $matchedColumns = [];

        foreach (array_keys($data) as $key) {
            if (preg_match($foreignKeyPattern, $key) && isset($data[$key])) {
                $query->where($key, $data[$key]);
                $matchedColumns[] = $key;
            }
        }

        if (empty($matchedColumns)) {
            return null;
        }

        $model = $query->first();

        // Pivot::delete()/save() build their own WHERE clause from the
        // model's internal $foreignKey/$relatedKey properties whenever the
        // table has no `id` attribute loaded -- which is always, now that
        // the id column was dropped from every pivot table (see the
        // remove_id_from_pivot_tables migration). Those properties are only
        // ever populated by setPivotKeys(), which Laravel calls when a pivot
        // is hydrated through its owning BelongsToMany relationship. A pivot
        // fetched directly via a plain query, as above, never goes through
        // that path, so both properties stay null and Pivot::getDeleteQuery()
        // builds `where([null => ..., null => ...])` -- collapsing to a
        // single `"" = ?` clause that Postgres rejects as a zero-length
        // quoted identifier. Set them explicitly from the columns we just
        // matched so delete()/update() target the real composite key.
        if ($model instanceof Pivot && count($matchedColumns) >= 2) {
            $model->setPivotKeys($matchedColumns[0], $matchedColumns[1]);
        }

        return $model;
    }

    /**
     * Render a model_id for inclusion in an error message. Composite pivot
     * keys arrive as arrays, so render those as JSON instead of triggering
     * PHP's "Array to string conversion" notice.
     */
    protected function describeModelId($modelId): string
    {
        if (is_string($modelId) || is_numeric($modelId)) {
            return (string) $modelId;
        }

        return json_encode($modelId) ?: 'unknown';
    }

    protected function handleUpdate($modelClass, $modelId, $data)
    {
        try {
            // FIRST: Remove reserved attributes immediately
            $reservedAttributes = ['_originalModel', '_shouldDelete'];
            foreach ($reservedAttributes as $reserved) {
                if (isset($data[$reserved])) {
                    unset($data[$reserved]);
                }
            }

            // Log the input data for debugging
            // Log::debug('handleUpdate input:', [
            //     'modelClass' => $modelClass,
            //     'modelId' => $modelId,
            //     'data' => $data,
            // ]);

            // Filter out appended attributes before processing
            $data = $this->filterAppendedAttributes($modelClass, $data);

            // Sanitize data to only include columns that exist in the database/model
            $data = $this->sanitizeData($modelClass, $data);

            // Coerce 1/0 sent for real boolean columns into a value the active
            // DB driver can store (see normalizeBooleanColumns() docblock)
            $data = $this->normalizeBooleanColumns($modelClass, $data);

            // Don't trust a client-supplied company_id -- pin it to the
            // authenticated device's own company so an update can't be used
            // to move a record to another tenant.
            $data = $this->enforceCallerCompanyId($data);

            // Log sanitized data
            // Log::debug('handleUpdate after sanitization:', [
            //     'data' => $data,
            // ]);

            if ($this->isPivotModel($modelClass)) {
                // Pivot models have no natural single-column id, so model_id is
                // not used here -- match the record by the foreign key columns
                // present in the payload instead (see findPivotModel()).
                $model = $this->findPivotModel($modelClass, $data);

                if (! $model) {
                    // Model not found, just ignore it
                    $this->markOutcome(PendingChangeTrace::OUTCOME_NOT_FOUND, 'Pivot row not found via foreign keys in data');
                    Log::warning('Pivot model not found via foreign keys in data, ignoring update', [
                        'modelClass' => $modelClass,
                        'data' => $data,
                    ]);

                    return null;
                }

                $this->assertOwnedByCallerCompany($model);

                if ($this->isStaleChange($model, $data)) {
                    $this->noteStaleChange('Ignoring stale pending change; touching record to notify devices of the newer data', $modelClass, $modelId, $model, $data);

                    $model->touch();

                    return $model;
                }

                $this->rememberRowBeforeChange($modelClass, $model);
                $model->update($data);

                return $model;
            } else {
                // For regular models, use hook method to find existing model
                $model = $this->findExistingModelForUpdate($modelClass, $modelId, $data);

                if (! $model) {
                    // Model not found, just ignore it
                    $this->markOutcome(PendingChangeTrace::OUTCOME_NOT_FOUND, 'Row not found');
                    Log::warning("Model not found with ID: {$modelId}, ignoring update", [
                        'modelClass' => $modelClass,
                        'modelId' => $modelId,
                    ]);

                    return null;
                }

                $this->assertOwnedByCallerCompany($model);

                if ($this->isStaleChange($model, $data)) {
                    $this->noteStaleChange('Ignoring stale pending change; touching record to notify devices of the newer data', $modelClass, $modelId, $model, $data);

                    $model->touch();

                    return $model;
                }

                $this->rememberRowBeforeChange($modelClass, $model);
                $model->update($data);

                return $model;
            }
        } catch (Throwable $e) {
            // Catch Throwable, not just Exception -- a PHP Error (TypeError, Error,
            // ArgumentCountError, etc.) here would otherwise skip this log entirely
            // and escape uncaught up to the generic outer handler.
            Log::error('Error in handleUpdate: '.$e->getMessage(), [
                'modelClass' => $modelClass,
                'modelId' => $modelId,
                'data' => $data,
            ]);

            // Wrap with the model and id so the sync response is self-explanatory
            // even if this escapes to the generic outer error handler instead of
            // being attributed to this specific change.
            throw new \RuntimeException(
                sprintf('Failed to update %s (id: %s): %s', $modelClass, $this->describeModelId($modelId), $e->getMessage()),
                0,
                $e
            );
        }
    }

    protected function handleDelete($modelClass, $modelId, $data = [])
    {
        try {
            if ($this->isPivotModel($modelClass)) {
                // Pivot models have no natural single-column id, so model_id is
                // not used here -- match the row by the foreign key columns
                // present in the payload instead (see findPivotModel()).
                // lockForUpdate() serializes concurrent deletes of the same row: a
                // second request blocks here until the first commits, then finds no
                // row and returns early -- instead of both racing into ->delete() and
                // colliding on the deleted_models unique constraint.
                $model = $this->findPivotModel($modelClass, is_array($data) ? $data : [], lockForUpdate: true);

                // If the model doesn't exist, consider the delete operation successful
                if (! $model) {
                    $this->markOutcome(PendingChangeTrace::OUTCOME_ALREADY_DELETED, 'Pivot row not found');

                    return true;
                }

                $this->assertOwnedByCallerCompany($model);

                $this->changeMeta['modelPosDeviceId'] = $model->getAttribute('pos_device_id');
                $this->rememberRowBeforeChange($modelClass, $model);

                return $this->deleteInSavepoint($model);
            } else {
                // For regular models, find by primary key. See the pivot branch above
                // for why lockForUpdate() is needed here.
                $model = $modelClass::withoutGlobalScopes()->lockForUpdate()->find($modelId);

                if (! $model) {
                    // If the model doesn't exist, consider the delete operation successful
                    $tombstoneAt = DB::table('deleted_models')->where('model', $modelClass)->where('key', (string) $modelId)->value('created_at');
                    $this->markOutcome(
                        PendingChangeTrace::OUTCOME_ALREADY_DELETED,
                        $tombstoneAt
                            ? "Row already deleted; its deleted_models tombstone was written at {$tombstoneAt}"
                            : 'Row not found and no deleted_models tombstone (deleted without tracking, or never existed)'
                    );

                    return true;
                }

<<<<<<< HEAD
                // Check if it's already tracked in deleted_models to prevent 1062 exception
                // which dooms the DB::transaction even if caught!
                $deletedModelClass = config('deleted-models.model', \Spatie\DeletedModels\Models\DeletedModel::class);
                if (class_exists($deletedModelClass) && method_exists($model, 'deleteWithoutKeeping')) {
                    $alreadyTracked = $deletedModelClass::where('model', $model->getMorphClass())
                        ->where('key', $model->getKey())
                        ->exists();
                        
                    if ($alreadyTracked) {
                        Log::info('Deletion already tracked in deleted_models, using deleteWithoutKeeping to prevent 1062 constraint violation.', [
                            'modelClass' => $modelClass,
                            'modelId' => $modelId,
                        ]);
                        return $model->deleteWithoutKeeping();
                    }
                }

                return $model->delete();
=======
                $this->assertOwnedByCallerCompany($model);

                $this->changeMeta['modelPosDeviceId'] = $model->getAttribute('pos_device_id');
                $this->rememberRowBeforeChange($modelClass, $model);

                return $this->deleteInSavepoint($model);
>>>>>>> 4b6d20c5e7a1f0fc191a5f68dfe82ebaf473ea4c
            }
        } catch (Throwable $e) {
            // Laravel normalizes unique-constraint violations into
            // UniqueConstraintViolationException regardless of driver (MySQL error
            // 1062 "Duplicate entry", Postgres SQLSTATE 23505 "duplicate key value
            // violates unique constraint"). This fires when the same delete is
            // processed twice and Spatie's KeepsDeletedModels trait tries to insert
            // a second deleted_models row for the same (model, key) -- ignore it
            // since the deletion is already tracked.
            if (
                $e instanceof UniqueConstraintViolationException &&
                Str::contains($e->getMessage(), 'deleted_models')
            ) {
                Log::warning('Deletion already tracked in deleted_models, skipping: '.$e->getMessage(), [
                    'modelClass' => $modelClass,
                    'modelId' => $modelId,
                ]);

                $this->markOutcome(PendingChangeTrace::OUTCOME_DUPLICATE_TOMBSTONE, 'deleted_models already has a tombstone for this row; it had been deleted before and was re-created');

                // Return true to indicate the delete was successful (already deleted)
                return true;
            }

            // Log the error for debugging
            Log::error('Error in handleDelete: '.$e->getMessage(), [
                'modelClass' => $modelClass,
                'modelId' => $modelId,
            ]);

            // Wrap with the model and id so the sync response is self-explanatory
            // even if this escapes to the generic outer error handler instead of
            // being attributed to this specific change.
            throw new \RuntimeException(
                sprintf('Failed to delete %s (id: %s): %s', $modelClass, $this->describeModelId($modelId), $e->getMessage()),
                0,
                $e
            );
        }
    }

    /**
     * Delete a model inside its own SAVEPOINT.
     *
     * handleDelete() deliberately swallows the deleted_models unique violation
     * raised by Spatie's KeepsDeletedModels when a delete is replayed. On
     * Postgres that failed INSERT aborts the surrounding transaction, and
     * Laravel's nested DB::transaction() never issues RELEASE SAVEPOINT -- it
     * only decrements its counter -- so swallowing the exception leaves the
     * whole batch's transaction aborted. Every later change then fails with
     * SQLSTATE[25P02] "current transaction is aborted". Rolling back to this
     * savepoint before the exception is swallowed keeps the transaction usable.
     */
    protected function deleteInSavepoint(Model $model): mixed
    {
        if (method_exists($model, 'deleteWithoutKeeping') && $this->refreshExistingTombstone($model)) {
            // The row was deleted before and then re-created, so its tombstone is
            // still there and inserting a second one would violate the unique
            // (model, key) index -- which rolls the whole delete back and leaves
            // the row alive for the device to re-send forever. Delete it and
            // reuse the tombstone instead.
            $this->markOutcome(PendingChangeTrace::OUTCOME_DUPLICATE_TOMBSTONE, 'Row deleted; deleted_models already had a tombstone for it (it had been deleted before and was re-created), so that tombstone was refreshed instead of inserting another');

            return DB::transaction(fn () => $model->deleteWithoutKeeping());
        }

        return DB::transaction(fn () => $model->delete());
    }

    /**
     * Refresh the tombstone already stored for this row, if any, so devices whose
     * last sync is newer than the original delete pull the deletion again
     * (DeletedModelController filters on updated_at).
     */
    protected function refreshExistingTombstone(Model $model): bool
    {
        $tombstone = DeletedModel::query()
            ->where('model', $model->getMorphClass())
            ->where('key', (string) $model->getKey())
            ->first();

        if (! $tombstone) {
            return false;
        }

        $tombstone->values = $model->attributesToKeep();
        $tombstone->updated_at = now();
        $tombstone->save();

        return true;
    }

    protected function decodeNestedJsonFields($data)
    {
        if (! is_array($data)) {
            return $data;
        }

        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $decoded = json_decode($value, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $data[$key] = $this->decodeNestedJsonFields($decoded);
                }
            } elseif (is_array($value)) {
                $data[$key] = $this->decodeNestedJsonFields($value);
            }
        }

        return $data;
    }
}
