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
     * Pending created/updated events awaiting dispatch after the current
     * transaction commits, keyed by "modelClass:rowIdentity" so that writing
     * the same row multiple times within one transaction collapses into a
     * single broadcast of its latest state instead of one per write.
     *
     * @var array<string, array{model: Model, event: string}>
     */
    protected static array $pendingModelEvents = [];

    protected static bool $flushRegistered = false;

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

            static::dispatchDataChangeEvent($model, 'created');
        });

        // Register updated event
        $modelClass::updated(function ($model) {
            // Skip if this is a Filament request - will be handled by FilamentDataSyncProvider
            if ($this->isFilamentRequest()) {
                return;
            }

            static::dispatchDataChangeEvent($model, 'updated');
        });

        // Register deleted event
        $modelClass::deleted(function ($model) {
            // Skip if this is a Filament request - FilamentDataSyncProvider already
            // dispatches deleted events via its DeleteAction/DeleteBulkAction hooks.
            // Without this check, a single Filament delete dispatches the event twice.
            if ($this->isFilamentRequest()) {
                return;
            }

            static::dispatchDataChangeEvent($model, 'deleted');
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
     * Queue a data change event for broadcasting (debounced, flushed after commit).
     *
     * Public and static so that callers the automatic model-event listeners
     * above deliberately skip -- Filament requests, where those listeners bail
     * out and FilamentDataSyncProvider only broadcasts the page's own record --
     * can push a related model (e.g. the inventory_outlet pivots behind an
     * item) through the very same pipeline. The debounce key is per row, so
     * queueing a row the listeners already queued -- or one written twice in
     * the same request -- still results in a single broadcast.
     *
     * @param Model $model
     * @param string $event
     * @return void
     */
    public static function dispatchDataChangeEvent($model, string $event): void
    {
        // Decide at change time, not at flush time: the flush below runs in
        // DB::afterCommit, which for a queued import chunk fires only after the
        // chunk's outer transaction commits -- long after withoutSync() ended.
        if (DataChangeEventService::isSuppressed()) {
            return;
        }

        // For deleted events, we need to dispatch immediately before the model is gone
        if ($event === 'deleted') {

            app(DataChangeEventService::class)
                ->dispatchDataChangeEvent($model, $event);
            return;
        }

        // Debounce: if the same row is written multiple times within one
        // transaction, keep only the latest state and flush once after commit,
        // instead of dispatching once per write.
        $key = static::debounceKey($model);

        // A row created and then updated in the same request (enabling
        // inventory tracking creates the inventory_outlet pivots, applying the
        // low stock threshold immediately updates them again) is one push, not
        // two: the flush below re-reads the row with fresh(), so the single
        // 'created' event already carries the final state -- and the device has
        // to be told the row is new, not that a row it never received changed.
        if ((static::$pendingModelEvents[$key]['event'] ?? null) === 'created') {
            $event = 'created';
        }

        static::$pendingModelEvents[$key] = ['model' => $model, 'event' => $event];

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
    }

    /**
     * Queue key identifying the row a model points at, not the PHP object.
     *
     * Pivot models such as InventoryOutlet declare no single primary key, so
     * getKey() is null for them and falling back to the object id would give
     * every instance of one row its own slot in the queue -- the pivot
     * enableTracking() just created and the one re-read a moment later to
     * apply the threshold would each be broadcast. Identify such a row by the
     * foreign keys forming its composite key instead.
     *
     * @param Model $model
     * @return string
     */
    protected static function debounceKey($model): string
    {
        $identifier = $model->getKey();

        if ($identifier === null || $identifier === '') {
            $compositeKey = collect($model->getAttributes())
                ->filter(fn ($value, string $attribute) => str_ends_with($attribute, '_id'))
                ->map(fn ($value, string $attribute) => $attribute . '=' . $value)
                ->sort()
                ->implode(',');

            $identifier = $compositeKey !== '' ? $compositeKey : spl_object_id($model);
        }

        return get_class($model) . ':' . $identifier;
    }
}
