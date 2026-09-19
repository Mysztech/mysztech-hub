<?php

namespace App\Services;

use App\Models\PusherTriggerLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Throwable;

/**
 * Compares what a data-sync broadcast carried with the record it was about, as
 * the server has it now: "received" is the model the devices were sent (the
 * stored payload), "existing" is the same record rebuilt from the database
 * through the same API resource the broadcast used.
 *
 * It is a comparison with the row *now*, not at broadcast time, so a field
 * that differs was either changed after the broadcast, or was wrong in it.
 * Only DataChangeOnServer payloads (a modelName plus the model) can be
 * compared; other events report STATUS_UNSUPPORTED.
 */
class PusherTriggerComparison
{
    /** Not a model broadcast: nothing to compare. */
    public const STATUS_UNSUPPORTED = 'unsupported';

    public const STATUS_COMPARED = 'compared';

    /** The record is gone from the server. */
    public const STATUS_ROW_MISSING = 'row_missing';

    /** The broadcast left the model out (too large), so devices fetch it through the API. */
    public const STATUS_NOT_IN_PAYLOAD = 'not_in_payload';

    /** The payload names no record id, or the model class cannot be found. */
    public const STATUS_UNRESOLVED = 'unresolved';

    /** Loading or building the current row threw. */
    public const STATUS_ERROR = 'error';

    /** Values are cut at this many characters. */
    public const MAX_VALUE_LENGTH = 1000;

    /**
     * @return array{
     *     status: string,
     *     message: ?string,
     *     event: ?string,
     *     model: ?string,
     *     model_id: ?string,
     *     current: ?array<string, mixed>,
     *     rows: array<int, array{field: string, existing: ?string, received: ?string, differs: bool}>,
     *     differing: int,
     * }
     */
    public function compare(PusherTriggerLog $log): array
    {
        $payload = (array) $log->payload;
        $modelName = $payload['modelName'] ?? null;

        $result = [
            'status' => self::STATUS_UNSUPPORTED,
            'message' => null,
            'event' => isset($payload['event']) ? (string) $payload['event'] : null,
            'model' => is_string($modelName) ? $modelName : null,
            'model_id' => null,
            'current' => null,
            'rows' => [],
            'differing' => 0,
        ];

        if (! $this->isComparable($log)) {
            return $result;
        }

        $broadcast = is_array($payload['model'] ?? null) ? $payload['model'] : null;
        $id = $broadcast['id'] ?? $payload['id'] ?? null;

        if (! is_scalar($id) || (string) $id === '') {
            return $this->finish($result, self::STATUS_UNRESOLVED, 'The payload has no record id, so the server row cannot be looked up.');
        }

        $result['model_id'] = (string) $id;

        $class = $this->modelClass($modelName);

        if ($class === null) {
            return $this->finish($result, self::STATUS_UNRESOLVED, "No model class found for \"{$modelName}\".");
        }

        try {
            $row = $class::query()->withoutGlobalScopes()->find($id);

            if ($row === null) {
                return $this->finish($result, self::STATUS_ROW_MISSING, $result['event'] === 'deleted'
                    ? 'The record no longer exists on the server, as expected: this broadcast announced its deletion.'
                    : 'The record no longer exists on the server. It was deleted after this broadcast.');
            }

            $current = $this->currentData($row);
        } catch (Throwable $e) {
            return $this->finish($result, self::STATUS_ERROR, 'Could not build the current server row: '.$e->getMessage());
        }

        $result['current'] = $current;
        $result['rows'] = FieldComparison::rows($current, $broadcast ?? [], self::MAX_VALUE_LENGTH);
        $result['differing'] = count(array_filter($result['rows'], fn (array $row): bool => $row['differs']));

        if ($broadcast === null) {
            return $this->finish($result, self::STATUS_NOT_IN_PAYLOAD, 'The model was left out of the broadcast (too large for Reverb), so devices fetched it through the API. The server row is shown for reference.');
        }

        return $this->finish($result, self::STATUS_COMPARED, null);
    }

    /**
     * Whether the log is a model broadcast (a modelName plus the model, or its
     * id when the model was left out). Cheap: does not touch the database.
     */
    public function isComparable(PusherTriggerLog $log): bool
    {
        $payload = (array) $log->payload;

        return is_string($payload['modelName'] ?? null)
            && (array_key_exists('model', $payload) || array_key_exists('id', $payload));
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    private function finish(array $result, string $status, ?string $message): array
    {
        $result['status'] = $status;
        $result['message'] = $message;

        return $result;
    }

    /**
     * @return class-string<Model>|null
     */
    private function modelClass(string $modelName): ?string
    {
        foreach ((array) config('data-sync.tracked_models', []) as $class) {
            if (class_basename($class) === $modelName && is_subclass_of($class, Model::class)) {
                return $class;
            }
        }

        // The name comes from a stored payload, so it is only ever resolved
        // inside App\Models and only when it is a plain class name.
        $guess = 'App\\Models\\'.$modelName;

        if (preg_match('/^\w+$/', $modelName) === 1 && class_exists($guess) && is_subclass_of($guess, Model::class)) {
            return $guess;
        }

        return null;
    }

    /**
     * The row as DataChangeEventService::prepareModelData() would broadcast it
     * now: the configured or conventional API resource, else the model itself,
     * JSON-encoded the way the broadcast is so both sides hold the same types.
     *
     * @return array<string, mixed>
     */
    private function currentData(Model $row): array
    {
        $resourceClass = $this->resourceClass($row);

        $data = $resourceClass !== null
            ? $resourceClass::make($row)->toArray(request())
            : $row->toArray();

        return (array) json_decode((string) json_encode($data), true);
    }

    /**
     * @return class-string<JsonResource>|null
     */
    private function resourceClass(Model $row): ?string
    {
        $class = get_class($row);
        $mapped = config('data-sync.resource_mapping', [])[$class] ?? null;

        if ($mapped !== null && class_exists($mapped)) {
            return $mapped;
        }

        $guessed = 'App\\Http\\Resources\\v1\\'.class_basename($class).'Resource';

        return class_exists($guessed) ? $guessed : null;
    }
}
