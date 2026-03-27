<?php

namespace App\Providers;

use Illuminate\Support\Facades\Log;
use App\Services\DataChangeEventService;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class DataSyncServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Publish the configuration file
        $this->publishes([
            __DIR__ . '/../../config/data-sync.php' => config_path('data-sync.php'),
        ], 'config');

        // Apply the TracksDataChanges trait to all configured models
        $this->applyTraitToModels();
    }

    /**
     * Apply the TracksDataChanges trait to all configured models
     * 
     * Note: We don't actually apply the trait here since traits must be used
     * with the 'use' keyword in the class definition. Instead, we just register
     * the model events for each tracked model.
     */
    protected function applyTraitToModels(): void
    {
        $trackedModels = config('data-sync.tracked_models', []);

        foreach ($trackedModels as $modelClass) {
            if (class_exists($modelClass)) {
                // Register the model events directly
                $this->registerModelEvents($modelClass);
            }
        }
    }

    /**
     * Register model events for data change tracking
     * 
     * @param string $modelClass
     * @return void
     */
    protected function registerModelEvents(string $modelClass): void
    {
        // Register created event
        $modelClass::created(function ($model) {
            // Skip if Filament is handling this event - check global flag
            if (isset($GLOBALS['filament_handling_events']) && $GLOBALS['filament_handling_events'] === true) {
                return;
            }

            // Skip if this is a Filament request - will be handled by FilamentDataSyncProvider
            if ($this->isFilamentRequest()) {
                return;
            }

            $this->dispatchDataChangeEvent($model, 'created');
        });

        // Register updated event
        $modelClass::updated(function ($model) {
            // Skip if Filament is handling this event - check global flag
            if (isset($GLOBALS['filament_handling_events']) && $GLOBALS['filament_handling_events'] === true) {
                Log::debug('DataSyncServiceProvider: Skipped (flag set)', [
                    'model' => get_class($model),
                    'id' => $model->id
                ]);
                return;
            }

            // Skip if this is a Filament request - will be handled by FilamentDataSyncProvider
            if ($this->isFilamentRequest()) {
                Log::debug('DataSyncServiceProvider: Skipped (Filament request)', [
                    'model' => get_class($model),
                    'id' => $model->id
                ]);
                return;
            }

            Log::debug('DataSyncServiceProvider: Dispatching updated event', [
                'model' => get_class($model),
                'id' => $model->id,
                'route' => request()->route() ? request()->route()->getName() : 'no-route'
            ]);
            $this->dispatchDataChangeEvent($model, 'updated');
        });

        // Register deleted event
        $modelClass::deleted(function ($model) {
            // Skip if Filament is handling this event - check global flag
            if (isset($GLOBALS['filament_handling_events']) && $GLOBALS['filament_handling_events'] === true) {
                return;
            }

            // For deleted events, we don't skip Filament requests
            // This ensures deleted events are always dispatched regardless of the source
            // Log::debug('DataSyncServiceProvider: Model deleted event triggered', [
            //     'model_class' => get_class($model),
            //     'model_id' => $model->id ?? 'unknown',
            //     'is_filament_request' => $this->isFilamentRequest()
            // ]);

            $this->dispatchDataChangeEvent($model, 'deleted');
        });
    }

    /**
     * Check if the current request is from Filament
     * 
     * @return bool
     */
    protected function isFilamentRequest(): bool
    {
        if (!app()->has('request')) {
            return false;
        }

        $request = app('request');

        // Check if this is a Filament request by examining the route name
        // All Filament routes will have names starting with 'filament.'
        if ($request->route() && $request->route()->named('filament.*')) {
            return true;
        }

        return false;
    }

    /**
     * Dispatch data change event
     *
     * @param Model $model
     * @param string $event
     * @return void
     */
    protected function dispatchDataChangeEvent($model, string $event): void
    {
        $modelClass = get_class($model);

        // For deleted events, we need to dispatch immediately before the model is gone
        if ($event === 'deleted') {
            Log::debug('DataSyncServiceProvider: Dispatching deleted event immediately', [
                'model_class' => $modelClass,
                'model_id' => $model->id ?? 'unknown',
                'event' => $event
            ]);

            app(DataChangeEventService::class)
                ->dispatchDataChangeEvent($model, $event);
            return;
        }

        // For other events, use DB::afterCommit to ensure all relationships are saved first
        DB::afterCommit(function () use ($model, $event, $modelClass) {
            // Get a fresh instance with all relationships loaded
            $freshModel = $model->fresh();
            if ($freshModel) {
                Log::debug('DataSyncServiceProvider: Dispatching delayed event', [
                    'model_class' => $modelClass,
                    'model_id' => $model->id ?? 'unknown',
                    'event' => $event
                ]);

                app(DataChangeEventService::class)
                    ->dispatchDataChangeEvent($freshModel, $event);
            }
        });
    }
}
