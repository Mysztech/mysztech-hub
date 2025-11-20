<?php

namespace App\Services;

use Exception;
use App\Events\DataChangeOnServer;
use App\Models\Outlet;
use App\Models\Shift;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;            
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;

class DataChangeEventService
{
    /**
     * Dispatch data change event if user is authenticated.
     *
     * @param Model $model The model that was changed
     * @param string $event The event type (created, updated, deleted, etc.)
     * @param string|null $resourceClass The resource class to use for the model (optional)
     * @return void
     */
    public function dispatchDataChangeEvent(Model $model, string $event, ?string $resourceClass = null): void
    {
        // For models with relationships, ensure we have the latest data
        // Check for common relationship methods
        $commonRelationships = ['outlets', 'outlet', 'company', 'shift'];

        foreach ($commonRelationships as $relationship) {
            if (method_exists($model, $relationship) && !$model->relationLoaded($relationship)) {
                try {
                    $model->load($relationship);
                } catch (Exception $e) {
                    // Silently continue if relationship can't be loaded
                }
            }
        }

        $modelName = class_basename($model);

        // Prepare model data with appropriate resource
        $modelData = $this->prepareModelData($model, $resourceClass);

        // Get the company from the authenticated user
        $company = auth()->user()->staff->company ?? null;
        if (!$company) {
            return;
        }

        // Collect all relevant shift IDs based on model relationships
        $shiftIds = $this->collectShiftIds($model, $company);

        // Dispatch events to all relevant shifts
        foreach ($shiftIds as $shiftId) {
            if (!$shiftId) {
                continue; // Skip null or empty shift IDs
            }

            // Convert JsonResource to array if needed
            $modelDataForEvent = $modelData;
            if ($modelData instanceof JsonResource) {
                $modelDataForEvent = $modelData->toArray(request());
            }

            // Prepare event data
            $eventData = [
                'event' => $event,
                'modelName' => $modelName,
                'model' => $modelDataForEvent,
            ];

            // Dispatch the event
            DataChangeOnServer::dispatch($shiftId, $eventData);
        }
    }

    /**
     * Check if a model should be tracked based on configuration
     * 
     * @param Model $model
     * @return bool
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
     * @param Model $model The model to prepare
     * @param string|null $resourceClass The resource class to use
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
     * Collect all shift IDs relevant to the model
     * 
     * @param Model $model The model being changed
     * @param mixed $company The company from authenticated user
     * @return array Array of shift IDs
     */
    private function collectShiftIds(Model $model, $company): array
    {
        $shiftIds = [];

        // Case : For realtionship with staff
        if (method_exists($model, 'staff') && $model->staff_id) {
            $staff = $model->staff()->with('outlets')->get();
            $outlets = $staff->flatMap->outlets->unique('id')->values();

            $shiftIds = $outlets->flatMap(function ($outlet) {
                return $this->getActiveShiftsForOutlet($outlet);
            })->values()->all();

            if (!empty($shiftIds)) {
                return $shiftIds;
            }
        }

        // Case 1: Model directly belongs to a shift
        if (method_exists($model, 'shift')) {
            $shiftIds[] = $model->shift_id;
            return $shiftIds;
        }

        // Case 2: Model belongs to an outlet
        if (method_exists($model, 'outlet') && isset($model->outlet_id)) {
            $outlet = Outlet::find($model->outlet_id);
            if ($outlet) {
                $shiftIds = $this->getActiveShiftsForOutlet($outlet);
            }
            return $shiftIds;
        }

        // Case 3: Model has many-to-many relationship with outlets
        if (method_exists($model, 'outlets')) {
            // Ensure outlets are loaded for any model with this relationship
            if (!$model->relationLoaded('outlets')) {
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
            if ($outlets && ($outlets instanceof Collection) && !$outlets->isEmpty()) {
                foreach ($outlets as $outlet) {
                    $activeShifts = $this->getActiveShiftsForOutlet($outlet);
                    $shiftIds = array_merge($shiftIds, $activeShifts);
                }
                return array_unique($shiftIds);
            }
        }

        // Case 4: Model belongs to a company
        if (method_exists($model, 'company') || isset($model->company_id)) {
            // Get all outlets for this company
            $company->outlets()->each(function ($outlet) use (&$shiftIds) {
                $activeShifts = $this->getActiveShiftsForOutlet($outlet);
                $shiftIds = array_merge($shiftIds, $activeShifts);
            });
            return array_unique($shiftIds);
        }

        return $shiftIds;
    }

    /**
     * Get active shifts for an outlet
     * 
     * @param Outlet $outlet
     * @return array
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
}
