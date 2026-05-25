<?php

namespace App\Services;

use App\Events\DataChangeOnServer;
use App\Models\Outlet;
use App\Models\Shift;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;

class DataChangeEventService
{
    /**
     * Dispatch data change event if user is authenticated.
     *
     * @param  Model  $model  The model that was changed
     * @param  string  $event  The event type (created, updated, deleted, etc.)
     * @param  string|null  $resourceClass  The resource class to use for the model (optional)
     */
    public function dispatchDataChangeEvent(Model $model, string $event, ?string $resourceClass = null): void
    {
        $shiftIds = [];

        // For models with relationships, ensure we have the latest data
        // Check for common relationship methods
        $commonRelationships = ['outlets', 'outlet', 'company', 'shift'];

        foreach ($commonRelationships as $relationship) {
            if (method_exists($model, $relationship) && ! $model->relationLoaded($relationship)) {
                try {
                    $model->load($relationship);
                } catch (Exception $e) {
                    // Silently continue if relationship can't be loaded
                }
            }
        }

        // Determine the company from the model's relationships (works for both super_admin and regular users)
        $company = $this->getCompanyFromModel($model);

        // If no company found from model, try to get from authenticated user
        if (! $company && auth()->user()) {
            $company = auth()->user()->staff->company ?? null;
        }

        if (! $company) {
            return;
        }

        // Collect all relevant shift IDs based on model relationships
        $shiftIds = $this->collectShiftIds($model, $company);

        $modelName = class_basename($model);

        // Prepare model data with appropriate resource
        $modelData = $this->prepareModelData($model, $resourceClass);

        // Filter out null or empty shift IDs
        $shiftIds = array_filter($shiftIds, fn($id) => !empty($id));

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

        // Check payload size and optimize if needed (8KB limit for Pusher)
        $eventData = $this->optimizePayloadSize($eventData, $model);

        // Dispatch a SINGLE event to ALL shifts (batch broadcasting)
        // Pusher will broadcast to multiple channels in one API call
        DataChangeOnServer::dispatch($shiftIds, $eventData);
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
     * Get the company from the model's relationships
     *
     * @param  Model  $model  The model to extract company from
     * @return mixed|null The company or null if not found
     */
    private function getCompanyFromModel(Model $model)
    {
        // Case 1: Model directly has company_id
        if (isset($model->company_id)) {
            return \App\Models\Company::find($model->company_id);
        }

        // Case 2: Model has a company relationship
        if (method_exists($model, 'company') && $model->company) {
            return $model->company;
        }

        // Case 3: Model has outlet_id → outlet → company
        if (isset($model->outlet_id)) {
            $outlet = Outlet::find($model->outlet_id);
            if ($outlet && $outlet->company) {
                return $outlet->company;
            }
        }

        // Case 4: Model has outlet relationship → company
        if (method_exists($model, 'outlet') && $model->outlet && $model->outlet->company) {
            return $model->outlet->company;
        }

        // Case 5: Model has outlets (many-to-many) → get company from first outlet
        if (method_exists($model, 'outlets')) {
            // Call as method and handle Builder (for HasOutletsThroughRelation trait)
            $outlets = $model->outlets();
            if ($outlets instanceof Builder) {
                $outlets = $outlets->get();
            }
            if ($outlets && $outlets->isNotEmpty() && $outlets->first()->company) {
                return $outlets->first()->company;
            }
        }

        // Case 6: Model has staff relationship → company
        if (method_exists($model, 'staff') && $model->staff && $model->staff->company) {
            return $model->staff->company;
        }

        return null;
    }

    /**
     * Collect all shift IDs relevant to the model
     *
     * @param  Model  $model  The model being changed
     * @param  mixed  $company  The company from authenticated user
     * @return array Array of shift IDs
     */
    private function collectShiftIds(Model $model, $company): array
    {
        $shiftIds = [];

        // Case 1: Model belongs to an outlet
        if (method_exists($model, 'outlet') && isset($model->outlet_id)) {
            $outlet = Outlet::find($model->outlet_id);
            if ($outlet) {
                $shiftIds = $this->getActiveShiftsForOutlet($outlet);
            }

            return $shiftIds;
        }

        // Case 2: Model has many-to-many relationship with outlets
        if (method_exists($model, 'outlets')) {
            // Ensure outlets are loaded for any model with this relationship
            if (! $model->relationLoaded('outlets')) {
                try {
                    $model->load('outlets');
                } catch (Exception $e) {
                    // Silently continue if relationship can't be loaded
                }
            }

            // Get the outlets - try both as a relationship and as a method
            $outlets = null;

            // First try as a loaded relationship
            if ($model->relationLoaded('outlets')) {
                $outlets = $model->outlets;
            } else {
                // Then try as a method
                $outlets = $model->outlets();

                // If it's a query builder, execute the query to get the collection
                if ($outlets instanceof Builder) {
                    $outlets = $outlets->get();
                }
            }

            // Now we should have a collection, check if it's not empty
            if ($outlets && ($outlets instanceof Collection) && ! $outlets->isEmpty()) {
                foreach ($outlets as $outlet) {
                    $activeShifts = $this->getActiveShiftsForOutlet($outlet);
                    $shiftIds = array_merge($shiftIds, $activeShifts);
                }

                return array_unique($shiftIds);
            }
        }

        // Case 3: Model belongs to a company
        if (method_exists($model, 'company') || isset($model->company_id)) {
            // Get all outlets for this company
            $company->outlets()->each(function ($outlet) use (&$shiftIds) {
                $activeShifts = $this->getActiveShiftsForOutlet($outlet);
                $shiftIds = array_merge($shiftIds, $activeShifts);
            });

            return array_unique($shiftIds);
        }

        // Case 4: For relationship with staff (handles User model)
        if (method_exists($model, 'staff')) {
            // Load the staff relationship if not already loaded
            if (!$model->relationLoaded('staff')) {
                try {
                    $model->load('staff.company.outlets');
                } catch (Exception $e) {
                    // Silently continue if relationship can't be loaded
                }
            }

            // Check if staff exists and has a company with outlets
            if ($model->staff && $model->staff->company) {
                $model->staff->company->outlets()->each(function ($outlet) use (&$shiftIds) {
                    $activeShifts = $this->getActiveShiftsForOutlet($outlet);
                    $shiftIds = array_merge($shiftIds, $activeShifts);
                });

                if (!empty($shiftIds)) {
                    return array_unique($shiftIds);
                }
            }
        }

        // Case 5: Model directly belongs to a shift
        if (method_exists($model, 'shift')) {
            $shiftIds[] = $model->shift_id;

            return $shiftIds;
        }

        return $shiftIds;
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
        $activePosDevices = \App\Models\PosDevice::withoutGlobalScopes()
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
     * Optimize payload size for Pusher (8KB limit)
     *
     * @param  array  $eventData  The event data to optimize
     * @param  Model  $model  The original model for reference
     * @return array Optimized event data
     */
    private function optimizePayloadSize(array $eventData, Model $model): array
    {
        // Calculate serialized size (in bytes)
        $serializedData = json_encode($eventData);
        $sizeInBytes = strlen($serializedData);
        $sizeLimit = 8 * 1024; // 8KB in bytes

        // If payload is within limit, return as is
        if ($sizeInBytes <= $sizeLimit) {
            return $eventData;
        }

        // Payload exceeds 8KB - replace model with null and add fetchUsingAPI flag
        $eventData['model'] = null;
        $eventData['id'] = $model->id ?? null;
        $eventData['fetchUsingAPI'] = true;

        return $eventData;
    }
}
