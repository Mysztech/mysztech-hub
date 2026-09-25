<?php

namespace App\Services;

use App\Events\DataChangeOnServer;
<<<<<<< HEAD
=======
use App\Jobs\BroadcastDataChangeJob;
use App\Models\Company;
>>>>>>> fb140a70441cc55547783a88dd6b5fc82f59026c
use App\Models\Outlet;
use App\Models\PosDevice;
use App\Models\Shift;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Resources\Json\JsonResource;

class DataChangeEventService
{
    /**
     * Bytes reserved for the HTTP request line, headers and auth query string
     * that Reverb counts against max_request_size on top of the JSON body
     * (~500-600 in practice; rounded up for a safety margin).
     */
    private const BROADCAST_HTTP_OVERHEAD_BYTES = 1024;

    /**
     * Static, not per-instance: DataChangeEventService is resolved fresh via
     * app(DataChangeEventService::class) at each call site, so per-instance
     * state would never be seen by the closures that check it.
     */
    private static bool $suppressed = false;

    /**
     * Run a bulk operation without triggering a Pusher broadcast per row —
     * e.g. the item importer, which would otherwise fire one broadcast per
     * imported item. Devices will not see the change until they next sync
     * manually; callers of a suppressed bulk operation are responsible for
     * telling the user to do that.
     */
    public static function withoutSync(callable $callback): mixed
    {
        $previous = self::$suppressed;
        self::$suppressed = true;

        try {
            return $callback();
        } finally {
            self::$suppressed = $previous;
        }
    }

    public static function isSuppressed(): bool
    {
        return self::$suppressed;
    }

    /**
     * Dispatch data change event if user is authenticated.
     *
     * @param  Model  $model  The model that was changed
     * @param  string  $event  The event type (created, updated, deleted, etc.)
     * @param  string|null  $resourceClass  The resource class to use for the model (optional)
     */
    public function dispatchDataChangeEvent(Model $model, string $event, ?string $resourceClass = null): void
    {
        if (self::$suppressed) {
            return;
        }

        // Determine the company from the model's relationships
        $company = $this->getCompanyFromModel($model);

        // If no company found from model, try to get from authenticated user
        if (! $company && auth()->user()) {
            $company = auth()->user()->staff->company ?? null;
        }

        if (! $company) {
            return;
        }

        // Realtime sync can be disabled per company by a superadmin; skip broadcasting entirely
        if (! $company->realtime_sync_enabled) {
            return;
        }

        // Collect all relevant shift IDs based on model relationships
        $shiftIds = $this->collectShiftIds($model, $company);

        $modelName = class_basename($model);

        // Prepare model data with appropriate resource
        $modelData = $this->prepareModelData($model, $resourceClass);

        // Filter out null or empty shift IDs
        $shiftIds = array_filter($shiftIds, fn ($id) => ! empty($id));

        // If no valid shift IDs, return early
        if (empty($shiftIds)) {
            return;
        }

        // Convert JsonResource to array if needed (do this ONCE, not per shift)
        $modelDataForEvent = $modelData;
        if ($modelData instanceof JsonResource) {
            $modelDataForEvent = $modelData->toArray(request());
        }

        // Prepare event data (do this ONCE, not per shift)
        $eventData = [
            'event' => $event,
            'modelName' => $modelName,
            'model' => $modelDataForEvent,
        ];

        // Check payload size and optimize if needed (Reverb's max request size)
        $eventData = $this->optimizePayloadSize($eventData, $model, $shiftIds);

        // Dispatch a SINGLE event to ALL shifts (batch broadcasting)
<<<<<<< HEAD
        // Pusher will broadcast to multiple channels in one API call
        DataChangeOnServer::dispatch($shiftIds, $eventData);
=======
        // Reverb will broadcast to multiple channels in one API call.
        // Queued on the dedicated broadcasts.fifo queue, grouped by company so
        // that all of a company's shifts see updates in the order they happened
        // (a shift is always scoped to one company) while different companies
        // still process in parallel.
        BroadcastDataChangeJob::dispatch($shiftIds, $eventData)
            ->onQueue('broadcasts.fifo')
            ->onGroup((string) $company->id);
>>>>>>> fb140a70441cc55547783a88dd6b5fc82f59026c
    }

    /**
     * Check if a model should be tracked based on configuration
     */
    private function shouldTrackModel(Model $model): bool
    {
        $trackedModels = config('data-sync.tracked_models', []);
        $modelClass = get_class($model);

        return in_array($modelClass, $trackedModels);
    }

    /**
     * Prepare model data with appropriate resource
     *
     * @param  Model  $model  The model to prepare
     * @param  string|null  $resourceClass  The resource class to use
     * @return mixed The prepared model data
     */
    private function prepareModelData(Model $model, ?string $resourceClass = null)
    {
        // If resource class is explicitly provided, use it
        if ($resourceClass !== null && class_exists($resourceClass)) {
            return $resourceClass::make($model);
        }

        // Check for custom resource mapping in config
        $resourceMapping = config('data-sync.resource_mapping', []);
        $modelClass = get_class($model);

        if (isset($resourceMapping[$modelClass]) && class_exists($resourceMapping[$modelClass])) {
            return $resourceMapping[$modelClass]::make($model);
        }

        // Try to guess resource class based on naming convention
        $baseModelName = class_basename($modelClass);
        $guessedResourceClass = "App\\Http\\Resources\\v1\\{$baseModelName}Resource";

        // Use guessed resource class if it exists, otherwise return model as is
        if (class_exists($guessedResourceClass)) {
            return $guessedResourceClass::make($model);
        }

        return $model;
    }

    /**
     * Helper: Resolve outlets to a Collection regardless of implementation
     * Handles both real relationships and HasOutletsThroughRelation trait
     */
    private function resolveOutletsCollection(Model $model): ?Collection
    {
        if (! method_exists($model, 'outlets')) {
            return null;
        }

        $outlets = $model->outlets();

        // Convert Builder or Relation to Collection
        if ($outlets instanceof Builder || $outlets instanceof Relation) {
            return $outlets->get();
        }

        // Already a Collection (shouldn't happen but handle it)
        if ($outlets instanceof Collection) {
            return $outlets;
        }

        return null;
    }

    /**
     * Get the company from the model's relationships
     */
    private function getCompanyFromModel(Model $model)
    {
        // Direct company relationship or ID
        if (isset($model->company_id)) {
            return Company::find($model->company_id);
        }
        if (method_exists($model, 'company') && $model->company) {
            return $model->company;
        }

        // Through single outlet
        if (isset($model->outlet_id)) {
            return Outlet::find($model->outlet_id)?->company;
        }
        if (method_exists($model, 'outlet') && $model->outlet) {
            return $model->outlet->company;
        }

        // Through outlets collection (many-to-many)
        $outlets = $this->resolveOutletsCollection($model);
        if ($outlets?->isNotEmpty()) {
            return $outlets->first()->company;
        }

        // Through staff
        if (method_exists($model, 'staff') && $model->staff) {
            return $model->staff->company;
        }

        return null;
    }

    /**
     * Collect all shift IDs relevant to the model
     */
    private function collectShiftIds(Model $model, $company): array
    {
        // Direct outlet relationship (single)
        if (isset($model->outlet_id) && $outlet = Outlet::find($model->outlet_id)) {
            return $this->getActiveShiftsForOutlet($outlet);
        }

        // Outlets collection (many-to-many)
        $outlets = $this->resolveOutletsCollection($model);
        if ($outlets?->isNotEmpty()) {
            $shiftIds = [];
            foreach ($outlets as $outlet) {
                $shiftIds = array_merge($shiftIds, $this->getActiveShiftsForOutlet($outlet));
            }

            return array_unique($shiftIds);
        }

        // Through company's outlets
        if ($company) {
            $shiftIds = [];
            $company->outlets()->each(function ($outlet) use (&$shiftIds) {
                $shiftIds = array_merge($shiftIds, $this->getActiveShiftsForOutlet($outlet));
            });

            return array_unique($shiftIds);
        }

        // Direct shift relationship
        if (method_exists($model, 'shift') && $model->shift_id) {
            return [$model->shift_id];
        }

        return [];
    }

    /**
     * Get active shifts for an outlet
     */
    private function getActiveShiftsForOutlet(Outlet $outlet): array
    {
        $shiftIds = [];

        // Get only the active shifts for each POS device in this outlet
        $posDevices = $outlet->posDevices()->get();

        foreach ($posDevices as $posDevice) {
            $activeShift = Shift::where('pos_device_id', $posDevice->id)
                ->whereNull('closed_at')
                ->latest()
                ->first();

            if ($activeShift) {
                $shiftIds[] = $activeShift->id;
            }
        }

        return $shiftIds;
    }

    /**
     * Get all active shifts across all companies
     * Returns only the latest shift per active device
     *
     * @return array Array of all active shift IDs
     */
    private function getAllActiveShifts(): array
    {
        $shiftIds = [];

        // Get all active POS devices across all companies
        $activePosDevices = PosDevice::withoutGlobalScopes()
            ->get();

        // For each active device, get only the latest unclosed shift
        foreach ($activePosDevices as $posDevice) {
            $latestShift = Shift::where('pos_device_id', $posDevice->id)
                ->whereNull('closed_at')
                ->withoutGlobalScopes()
                ->latest()
                ->first();

            if ($latestShift) {
                $shiftIds[] = $latestShift->id;
            }
        }

        return $shiftIds;
    }

    /**
     * Optimize payload size for Reverb (max request size, 10,000 bytes by default)
     *
     * @param  array  $eventData  The event data to optimize
     * @param  Model  $model  The original model for reference
     * @param  array<int, string|int>  $shiftIds  The shifts the event will be broadcast to
     * @return array Optimized event data
     */
    private function optimizePayloadSize(array $eventData, Model $model, array $shiftIds): array
    {
        // If the request Reverb will receive fits its limit, return as is
        if ($this->broadcastRequestBodySize($eventData, $shiftIds) <= $this->maxBroadcastBodyBytes()) {
            return $eventData;
        }

        // Too large for Reverb - replace model with null and add fetchUsingAPI flag
        $eventData['model'] = null;
        $eventData['id'] = $model->id ?? null;
        $eventData['fetchUsingAPI'] = true;

        return $eventData;
    }

    /**
     * Largest request body (in bytes) we allow ourselves to send to Reverb.
     *
     * Reverb rejects a publish with 413 once the whole HTTP request (request
     * line, headers and body) exceeds max_request_size, and a rejected
     * publish means devices get nothing at all — whereas an oversized model
     * only costs them one API fetch. So we reserve room for the headers.
     * Keep REVERB_MAX_REQUEST_SIZE equal to the cluster's actual limit.
     */
    private function maxBroadcastBodyBytes(): int
    {
        $maxRequestSize = (int) config('reverb.servers.reverb.max_request_size', 10_000);

        return max(0, $maxRequestSize - self::BROADCAST_HTTP_OVERHEAD_BYTES);
    }

    /**
     * Size in bytes of the JSON body the Pusher SDK POSTs to Reverb for this
     * broadcast: the payload is JSON-encoded into a string (so it is escaped
     * a second time inside the body) next to the channel list. Laravel sends
     * at most 100 channels per call, so the fullest chunk is the worst case.
     *
     * @param  array<int, string|int>  $shiftIds
     */
    private function broadcastRequestBodySize(array $eventData, array $shiftIds): int
    {
        $data = json_encode($eventData);

        $channels = collect((new DataChangeOnServer($shiftIds, $eventData))->broadcastOn())
            ->map(fn ($channel) => $channel->name);

        return $channels
            ->chunk(100)
            ->map(fn ($chunk) => strlen(json_encode([
                'name' => DataChangeOnServer::class,
                'data' => $data,
                'channels' => $chunk->values()->all(),
            ])))
            ->max() ?? 0;
    }
}
