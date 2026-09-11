<?php

namespace App\Traits;

use App\Http\Requests\v1\PendingChangeSyncRequest;
use Exception;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

trait ProcessPendingChanges
{
    protected ?string $successMessage = null;

    protected ?string $haltMessage = null;

    protected array $changes = [];

    /**
     * Call a hook method (e.g. "beforeProcess", "afterProcess") if it exists.
     */
    protected function callHook(string $hook): void
    {
        if (! method_exists($this, $hook)) {
            return;
        }

        $this->{$hook}();
    }

    /**
     * Halts the processing of pending changes, and causes the response to immediately
     * return a 422 status code with a JSON response containing an error message.
     * The error message will be the value of the $haltMessage property if it is set,
     * otherwise it will be a generic message.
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
                $this->callHook('beforeProcess');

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

                        $result = null;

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

                        if ($result) {
                            $processedChanges[] = [
                                'id' => $id,
                                'model_name' => $modelName,
                                'model_id' => $modelId,
                                'operation' => $operation,
                            ];
                        }
                    } catch (Exception $e) {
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

                $this->callHook('afterProcess');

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

    protected function handleCreate($modelClass, $data, $modelId = null)
    {
        try {
            if ($this->isPivotModel($modelClass)) {
                // For pivot models, we need to check if a record with the same composite keys already exists
                $query = $modelClass::withoutGlobalScopes()->query();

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

                if (is_array($keys)) {
                    // Use the composite keys from model_id to find an existing record
                    foreach ($keys as $key => $value) {
                        $query->where($key, $value);
                    }
                } else {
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
                // Check if the model exists
                $existingModel = $modelClass::withoutGlobalScopes()->where('id', $modelId)->first();

                if ($existingModel) {

                    // Update existing model
                    $existingModel->fill($data);
                    $existingModel->save();

                    return $existingModel;
                } else {

                    // Create new model with explicit data
                    $newData = array_merge(['id' => $modelId], $data);
                    $newModel = new $modelClass($newData);
                    $newModel->save();

                    return $newModel;
                }
            }
        } catch (Exception $e) {
            // Log the error for debugging
            Log::error('Error in handleCreate: '.$e->getMessage(), [
                'modelClass' => $modelClass,
                'modelId' => $modelId,
                'data' => $data,
            ]);

            // Re-throw the exception to be caught by the main try-catch block
            throw $e;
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

        // Check if it has a composite primary key (no incrementing ID)
        if (! $model->incrementing) {
            return true;
        }

        // Check if the primary key is null or not 'id'
        if ($model->getKeyName() === null || $model->getKeyName() !== 'id') {
            return true;
        }

        // Check if the table name contains the typical pivot table naming pattern
        $tableName = $model->getTable();
        if (preg_match('/^.*_.*_.*$/', $tableName) || strpos($tableName, '_pivot_') !== false) {
            return true;
        }

        return false;
    }

    protected function handleUpdate($modelClass, $modelId, $data)
    {
        try {
            // Log the input data for debugging
            // Log::debug("handleUpdate input:", [
            //     'modelClass' => $modelClass,
            //     'modelId' => $modelId,
            //     'data' => $data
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

                if (is_array($keys)) {
                    // Use where clauses for each key in the composite key
                    $query = $modelClass::withoutGlobalScopes()->query();
                    foreach ($keys as $key => $value) {
                        $query->where($key, $value);
                    }
                    $model = $query->first();
                } else {
                    // Fallback to regular find if modelId is not a composite key
                    $model = $modelClass::withoutGlobalScopes()->find($modelId);
                }

                if ($model) {
                    // Update the model with all data including extra attributes
                    // This will automatically update the updated_at timestamp if the model uses timestamps
                    $model->update($data);

                    // If the model has timestamps but they weren't included in the data,
                    // the updated_at will be set automatically by Laravel's timestamp trait
                }
            } else {
                // Regular model with primary key
                $model = $modelClass::withoutGlobalScopes()->where('id', $modelId)->first();
                if ($model) {
                    $model->fill($data);
                    $model->save();
                } else {
                    // If the model is not found, create a new one
                    $newData = array_merge(['id' => $modelId], $data);
                    $model = new $modelClass($newData);
                    $model->save();
                }
            }

            // Log::debug("handleUpdate result:", ['model' => $model ? $model->toArray() : null]);
            return $model ?? null;
        } catch (Exception $e) {
            // Log the error for debugging
            Log::error('Error in handleUpdate: '.$e->getMessage(), [
                'modelClass' => $modelClass,
                'modelId' => $modelId,
                'data' => $data,
                'trace' => $e->getTraceAsString(),
            ]);

            // Re-throw the exception to be caught by the main try-catch block
            throw $e;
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

                if (is_array($keys)) {
                    // Use where clauses for each key in the composite key
                    $query = $modelClass::withoutGlobalScopes()->query();
                    foreach ($keys as $key => $value) {
                        $query->where($key, $value);
                    }
                    $model = $query->first();
                } else {
                    // Fallback to regular find if modelId is not a composite key
                    $model = $modelClass::withoutGlobalScopes()->find($modelId);
                }

                if ($model) {
                    $model->delete();
                }
            } else {
                // Regular model with primary key
                $model = $modelClass::withoutGlobalScopes()->where('id', $modelId)->first();
                if ($model) {
                    $model->delete();
                }
            }

            return true;
        } catch (Exception $e) {
            // Log the error for debugging
            Log::error('Error in handleDelete: '.$e->getMessage(), [
                'modelClass' => $modelClass,
                'modelId' => $modelId,
            ]);

            // Re-throw the exception to be caught by the main try-catch block
            throw $e;
        }
    }

    /**
     * Recursively decode any JSON strings within an array
     *
     * @param  array  $data  The array that may contain JSON strings
     * @return array The array with all JSON strings decoded
     */
    protected function decodeNestedJsonFields(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($value) && ! empty($value)) {
                // Check if the string is a valid JSON
                $decoded = json_decode($value, true);
                if (json_last_error() === JSON_ERROR_NONE && $decoded !== null) {
                    // If it's a valid JSON, replace the string with the decoded value
                    $data[$key] = $decoded;
                }
            } elseif (is_array($value)) {
                // If it's an array, recursively process it
                $data[$key] = $this->decodeNestedJsonFields($value);
            }
        }

        return $data;
    }
}
