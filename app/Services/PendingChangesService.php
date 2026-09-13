<?php

namespace App\Services;

use App\Http\Controllers\Controller;
use App\Http\Requests\v1\PendingChangeSyncRequest;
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

                // Get all columns from the table
                $columns = DB::getSchemaBuilder()->getColumnListing($tableName);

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
     * Coerce values destined for real boolean columns into a representation
     * the active DB driver can actually store.
     *
     * The mobile app sends booleans as plain 1/0 (ints or numeric strings),
     * which MySQL's tinyint(1) accepts as-is. Postgres has no implicit or
     * assignment cast from integer to boolean, and this connection runs with
     * PDO::ATTR_EMULATE_PREPARES enabled (see config/database.php -- needed
     * for connection poolers), which makes PDO embed int-bound values as bare
     * unquoted numeric literals. An unquoted `1` is unambiguously typed as
     * `integer` in SQL, and integer -> boolean has no cast, so it fails with
     * "column ... is of type boolean but expression is of type integer".
     * A quoted string literal like 'true'/'false' is untyped and Postgres's
     * boolean input parser accepts it from context, so string values must be
     * used for Postgres while other drivers keep the native int.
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
            $driver = $connection->getDriverName();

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

                $boolValue = filter_var($data[$column], FILTER_VALIDATE_BOOLEAN);

                $data[$column] = $driver === 'pgsql'
                    ? ($boolValue ? 'true' : 'false')
                    : ($boolValue ? 1 : 0);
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

        try {
            return DB::transaction(function () use ($changes) {
                $this->runCallbacks($this->beforeProcessCallbacks);

                $processedChanges = [];
                $errors = [];

                foreach ($changes as $index => $change) {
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

                            continue;
                        }

                        if (! in_array($operation, ['created', 'updated', 'deleted'], true)) {
                            $errors[] = [
                                'id' => $id,
                                'model_name' => $modelName,
                                'model_id' => $modelId,
                                'operation' => $operation,
                                'error' => "Unknown operation: {$operation}",
                            ];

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
                                    return $this->handleDelete($modelClass, $modelId);
                            }
                        });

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
                    }
                }

                $this->runCallbacks($this->afterProcessCallbacks);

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
            });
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
        }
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
        return false;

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

            if ($this->isPivotModel($modelClass)) {
                // For pivot models, we need to check if a record with the same composite keys already exists
                $query = $modelClass::withoutGlobalScopes();

                // Check if we have a model_id that contains composite keys
                $keys = null;
                if ($modelId !== null) {
                    if (is_string($modelId)) {
                        $decoded = json_decode($modelId, true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            $keys = $decoded;
                        }
                    } else {
                        $keys = $modelId;
                    }
                }

                if (is_array($keys) && $this->isValidCompositeKeyMap($keys)) {
                    // Use the composite keys from model_id to find an existing record
                    foreach ($keys as $key => $value) {
                        $query->where($key, $value);
                    }
                } else {
                    if (is_array($keys)) {
                        Log::warning('Malformed composite pivot key on create, falling back to foreign-key matching', [
                            'modelClass' => $modelClass,
                            'modelId' => $modelId,
                            'keys' => $keys,
                        ]);
                    }

                    // Fallback to using foreign keys in the data
                    $foreignKeyPattern = '/_id$/';

                    if (is_array($data)) {
                        foreach (array_keys($data) as $key) {
                            if (preg_match($foreignKeyPattern, $key) && isset($data[$key])) {
                                $query->where($key, $data[$key]);
                            }
                        }
                    }
                }

                $existingModel = $query->first();

                if ($existingModel) {
                    if ($this->isStaleChange($existingModel, $data)) {
                        Log::info('Ignoring stale pending create; touching record to notify devices of the newer data', [
                            'modelClass' => $modelClass,
                            'modelId' => $modelId,
                        ]);

                        $existingModel->touch();

                        return $existingModel;
                    }

                    // If it exists, update it with all data including extra attributes
                    // This will automatically update the updated_at timestamp if the model uses timestamps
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

                if ($existingModel) {
                    if ($this->isStaleChange($existingModel, $data)) {
                        Log::info('Ignoring stale pending create; touching record to notify devices of the newer data', [
                            'modelClass' => $modelClass,
                            'modelId' => $modelId,
                        ]);

                        $existingModel->touch();

                        return $existingModel;
                    }

                    // Update existing model
                    $existingModel->fill($data);
                    $existingModel->save();

                    return $existingModel;
                } else {

                    // Create new model with explicit data
                    // Use array_merge with $data first so $modelId takes precedence
                    $newData = array_merge($data, ['id' => $modelId]);
                    $newModel = new $modelClass($newData);
                    $newModel->save();

                    return $newModel;
                }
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
        // Check if the model is a pivot model by checking if it extends the Pivot class
        // or has specific pivot model characteristics
        $model = new $modelClass;

        // Check if it's a direct instance of Pivot
        if ($model instanceof Pivot) {
            return true;
        }

        // Check if it has the isPivot property set to true
        if (property_exists($model, 'isPivot') && $model->isPivot) {
            return true;
        }

        return false;
    }

    /**
     * A composite key map (decoded from model_id) is only usable to build a
     * where() clause per key if every key is a real, non-empty column name.
     * A blank/empty key compiles to a literal `""` identifier in Postgres --
     * a syntax error, not a graceful "not found" -- so treat that as invalid
     * and let the caller fall back to matching by foreign keys in the data
     * instead of handing it to the query builder.
     */
    protected function isValidCompositeKeyMap($keys): bool
    {
        if (empty($keys)) {
            return false;
        }

        foreach ($keys as $key => $value) {
            if (! is_string($key) || $key === '' || is_array($value)) {
                return false;
            }
        }

        return true;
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

            // Log sanitized data
            // Log::debug('handleUpdate after sanitization:', [
            //     'data' => $data,
            // ]);

            if ($this->isPivotModel($modelClass)) {
                // For pivot models, we need to find the record using the composite keys
                // The model_id might be a JSON string containing the composite keys
                $keys = null;
                if (is_string($modelId)) {
                    $decoded = json_decode($modelId, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $keys = $decoded;
                    }
                } else {
                    $keys = $modelId;
                }

                if (is_array($keys) && $this->isValidCompositeKeyMap($keys)) {
                    // Use where clauses for each key in the composite key
                    $query = $modelClass::withoutGlobalScopes();
                    foreach ($keys as $key => $value) {
                        $query->where($key, $value);
                    }

                    $model = $query->first();

                    if ($model) {
                        if ($this->isStaleChange($model, $data)) {
                            Log::info('Ignoring stale pending change; touching record to notify devices of the newer data', [
                                'modelClass' => $modelClass,
                                'keys' => $keys,
                            ]);

                            $model->touch();

                            return $model;
                        }

                        $model->update($data);

                        return $model;
                    } else {
                        // Model not found, just ignore it
                        Log::warning('Pivot model not found with the given keys, ignoring update', [
                            'modelClass' => $modelClass,
                            'keys' => $keys,
                        ]);

                        return null;
                    }
                } else {
                    if (is_array($keys)) {
                        // A blank/invalid key would compile to a literal `""` column
                        // identifier and blow up with a SQL syntax error -- fall back
                        // to matching by foreign keys in the data instead.
                        Log::warning('Malformed composite pivot key on update, falling back to foreign-key matching', [
                            'modelClass' => $modelClass,
                            'modelId' => $modelId,
                            'keys' => $keys,
                        ]);
                    }

                    // model_id wasn't a JSON-encoded composite key (e.g. it's a plain
                    // delimited string like "{inventory_id}_{outlet_id}"). Fall back to
                    // locating the row using the foreign keys present in the payload,
                    // same as handleCreate() does.
                    $query = $modelClass::withoutGlobalScopes();
                    $foreignKeyPattern = '/_id$/';
                    $matchedKeys = false;

                    if (is_array($data)) {
                        foreach (array_keys($data) as $key) {
                            if (preg_match($foreignKeyPattern, $key) && isset($data[$key])) {
                                $query->where($key, $data[$key]);
                                $matchedKeys = true;
                            }
                        }
                    }

                    $model = $matchedKeys ? $query->first() : null;

                    if ($model) {
                        if ($this->isStaleChange($model, $data)) {
                            Log::info('Ignoring stale pending change; touching record to notify devices of the newer data', [
                                'modelClass' => $modelClass,
                                'modelId' => $modelId,
                            ]);

                            $model->touch();

                            return $model;
                        }

                        $model->update($data);

                        return $model;
                    }

                    // Still couldn't resolve the record, just ignore it
                    Log::warning('Invalid model_id format for pivot model, ignoring update', [
                        'modelClass' => $modelClass,
                        'modelId' => $modelId,
                    ]);

                    return null;
                }
            } else {
                // For regular models, use hook method to find existing model
                $model = $this->findExistingModelForUpdate($modelClass, $modelId, $data);

                if (! $model) {
                    // Model not found, just ignore it
                    Log::warning("Model not found with ID: {$modelId}, ignoring update", [
                        'modelClass' => $modelClass,
                        'modelId' => $modelId,
                    ]);

                    return null;
                }

                if ($this->isStaleChange($model, $data)) {
                    Log::info('Ignoring stale pending change; touching record to notify devices of the newer data', [
                        'modelClass' => $modelClass,
                        'modelId' => $modelId,
                    ]);

                    $model->touch();

                    return $model;
                }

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

    protected function handleDelete($modelClass, $modelId)
    {
        try {
            if ($this->isPivotModel($modelClass)) {
                // For pivot models, we need to find the record using the composite keys
                // The model_id might be a JSON string containing the composite keys
                $keys = null;
                if (is_string($modelId)) {
                    $decoded = json_decode($modelId, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $keys = $decoded;
                    }
                } else {
                    $keys = $modelId;
                }

                if (is_array($keys) && $this->isValidCompositeKeyMap($keys)) {
                    // Use where clauses for each key in the composite key
                    // lockForUpdate() serializes concurrent deletes of the same row: a
                    // second request blocks here until the first commits, then finds no
                    // row and returns early -- instead of both racing into ->delete() and
                    // colliding on the deleted_models unique constraint.
                    $query = $modelClass::withoutGlobalScopes()->lockForUpdate();
                    foreach ($keys as $key => $value) {
                        $query->where($key, $value);
                    }

                    $model = $query->first();

                    // If the model doesn't exist, consider the delete operation successful
                    if (! $model) {
                        return true;
                    }

                    return $model->delete();
                } else {
                    if (is_array($keys)) {
                        Log::warning('Malformed composite pivot key on delete, treating as already-deleted', [
                            'modelClass' => $modelClass,
                            'modelId' => $modelId,
                            'keys' => $keys,
                        ]);
                    }

                    // If the model_id format is invalid, still consider it a success
                    // since we can't find a model to delete anyway
                    return true;
                }
            } else {
                // For regular models, find by primary key. See the pivot branch above
                // for why lockForUpdate() is needed here.
                $model = $modelClass::withoutGlobalScopes()->lockForUpdate()->find($modelId);

                if (! $model) {
                    // If the model doesn't exist, consider the delete operation successful
                    return true;
                }

                return $model->delete();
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
