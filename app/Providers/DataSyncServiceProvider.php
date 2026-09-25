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
            // Skip if this is a Filament request - will be handled by FilamentDataSyncProvider
            if ($this->isFilamentRequest()) {
                return;
            }

            $this->dispatchDataChangeEvent($model, 'created');
        });

        // Register updated event
        $modelClass::updated(function ($model) {
            // Skip if this is a Filament request - will be handled by FilamentDataSyncProvider
            if ($this->isFilamentRequest()) {
                return;
            }

            $this->dispatchDataChangeEvent($model, 'updated');
        });

        // Register deleted event
        $modelClass::deleted(function ($model) {
            // For deleted events, we don't skip Filament requests
            // This ensures deleted events are always dispatched regardless of the source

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
<<<<<<< HEAD
        $modelClass = get_class($model);
=======
        // Decide at change time, not at flush time: the flush below runs in
        // DB::afterCommit, which for a queued import chunk fires only after the
        // chunk's outer transaction commits -- long after withoutSync() ended.
        if (DataChangeEventService::isSuppressed()) {
            return;
        }
>>>>>>> fb140a70441cc55547783a88dd6b5fc82f59026c

        // For deleted events, we need to dispatch immediately before the model is gone
        if ($event === 'deleted') {

            app(DataChangeEventService::class)
                ->dispatchDataChangeEvent($model, $event);
            return;
        }

        // For other events, use DB::afterCommit to ensure all relationships are saved first
        DB::afterCommit(function () use ($model, $event, $modelClass) {
            // Get a fresh instance with all relationships loaded
            $freshModel = $model->fresh();
            if ($freshModel) {

<<<<<<< HEAD
                app(DataChangeEventService::class)
                    ->dispatchDataChangeEvent($freshModel, $event);
            }
        });
=======
        if (! static::$flushRegistered) {
            static::$flushRegistered = true;

            // Use DB::afterCommit to ensure all relationships are saved first
            DB::afterCommit(function () {
                $pending = static::$pendingModelEvents;
                static::$pendingModelEvents = [];
                static::$flushRegistered = false;

                foreach ($pending as $entry) {
                    // This runs after the COMMIT, so the data is already saved. A failure here must
                    // not surface as a failed request (the client would re-send a batch that was
                    // persisted) or stop the remaining events from notifying other devices.
                    try {
                        // Get a fresh instance with all relationships loaded
                        $freshModel = $entry['model']->fresh();
                        if ($freshModel) {
                            app(DataChangeEventService::class)
                                ->dispatchDataChangeEvent($freshModel, $entry['event']);
                        }
                    } catch (\Throwable $e) {
                        Log::error("Failed to dispatch data change event '{$entry['event']}' for ".get_class($entry['model']).': '.$e->getMessage(), [
                            'model_key' => $entry['model']->getKey(),
                        ]);
                    }
                }
            });
        }
>>>>>>> fb140a70441cc55547783a88dd6b5fc82f59026c
    }
}
