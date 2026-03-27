<?php

namespace App\Providers;

use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use App\Services\DataChangeEventService;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class FilamentDataSyncProvider extends ServiceProvider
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
        // Get the list of tracked models from config
        $trackedModels = config('data-sync.tracked_models', []);

        // Create a map of model class names to their full class names for quick lookup
        $trackedModelMap = [];
        foreach ($trackedModels as $modelClass) {
            $trackedModelMap[class_basename($modelClass)] = $modelClass;
        }

        // Register a callback to be executed after Filament saves a record
        Filament::serving(function () use ($trackedModelMap) {
            // Set global flag to indicate Filament is handling events
            // This prevents DataSyncServiceProvider from duplicating events
            $GLOBALS['filament_handling_events'] = true;
            Log::debug('FilamentDataSyncProvider: Flag set, Filament is serving');

            // This hook runs after a record is created in Filament
            Filament::registerRenderHook(
                'panels::page.create-record.after-create',
                function ($record) use ($trackedModelMap) {
                    Log::debug('FilamentDataSyncProvider: Create hook triggered', [
                        'record' => $record ? get_class($record) : 'null'
                    ]);
                    $this->handleModelChange($record, 'created', $trackedModelMap);
                    return null;
                }
            );

            // This hook runs after a record is saved in Filament
            Filament::registerRenderHook(
                'panels::page.edit-record.after-save',
                function ($record) use ($trackedModelMap) {
                    Log::debug('FilamentDataSyncProvider: Edit hook triggered', [
                        'record' => $record ? get_class($record) : 'null',
                        'id' => $record ? ($record->id ?? 'no-id') : 'null'
                    ]);
                    $this->handleModelChange($record, 'updated', $trackedModelMap);
                    return null;
                }
            );

            // Register delete action hooks for all resources
            DeleteAction::configureUsing(function (DeleteAction $action) use ($trackedModelMap) {
                $action->after(function ($record) use ($trackedModelMap) {
                    if ($record) {
                        $this->handleModelChange($record, 'deleted', $trackedModelMap);
                    }
                });
            });

            // Also register for bulk delete actions
            DeleteAction::configureUsing(function (DeleteAction $action) use ($trackedModelMap) {
                $action->after(function ($record) use ($trackedModelMap) {
                    if ($record) {
                        $this->handleModelChange($record, 'deleted', $trackedModelMap);
                    }
                });
            });

            // Register for bulk delete actions
            DeleteBulkAction::configureUsing(function (DeleteBulkAction $action) use ($trackedModelMap) {
                $action->after(function ($records) use ($trackedModelMap) {
                    foreach ($records as $record) {
                        $this->handleModelChange($record, 'deleted', $trackedModelMap);
                    }
                });
            });
        });

        // Disable automatic model events for models being saved through Filament
        // This prevents duplicate events and ensures relationships are saved first
        Model::preventSilentlyDiscardingAttributes();

        // Listen for database transactions to detect when Filament has completed saving
        DB::afterCommit(function () {
            Log::debug('FilamentDataSyncProvider: DB afterCommit triggered', [
                'is_filament' => $this->isFilamentRequest(),
                'has_pending' => isset($GLOBALS['filament_pending_model_events']),
                'pending_count' => isset($GLOBALS['filament_pending_model_events']) ? count($GLOBALS['filament_pending_model_events']) : 0
            ]);

            // This runs after a database transaction is committed
            // At this point, all relationships should be saved
            if ($this->isFilamentRequest() && isset($GLOBALS['filament_pending_model_events'])) {
                Log::debug('FilamentDataSyncProvider: Processing pending events');

                // Sort events by timestamp to ensure proper order
                uasort($GLOBALS['filament_pending_model_events'], function ($a, $b) {
                    return $a['timestamp'] <=> $b['timestamp'];
                });

                // Process all models in a single pass, but ensure we get fresh instances
                foreach ($GLOBALS['filament_pending_model_events'] as $key => $event) {
                    // Get a fresh instance with all relationships loaded
                    $freshModel = $event['model']->fresh();
                    if ($freshModel) {
                        Log::debug('FilamentDataSyncProvider: Processing model event', [
                            'model_class' => $event['model_class'],
                            'model_id' => $event['model_id'],
                            'event' => $event['event']
                        ]);

                        // The DataChangeEventService will handle loading relationships
                        // and the DB::afterCommit in DataSyncServiceProvider ensures
                        // all relationships are saved before events are dispatched
                        app(DataChangeEventService::class)->dispatchDataChangeEvent(
                            $freshModel,
                            $event['event']
                        );
                    }
                }

                // Clear the pending events and flag
                unset($GLOBALS['filament_pending_model_events']);
                unset($GLOBALS['filament_handling_events']);
                Log::debug('FilamentDataSyncProvider: Cleared pending events and flag');
            }
        });
    }

    /**
     * Handle model change and queue it for processing after transaction completes
     * 
     * @param Model $record The model that was changed
     * @param string $event The event type (created, updated, deleted)
     * @param array $trackedModelMap Map of model base names to full class names
     * @return void
     */
    private function handleModelChange($record, string $event, array $trackedModelMap): void
    {
        if (!$record instanceof Model) {
            return;
        }

        $modelClass = get_class($record);
        $modelBaseName = class_basename($record);

        // Check if this model is in our tracked models list
        if (!isset($trackedModelMap[$modelBaseName])) {
            return;
        }

        Log::debug('FilamentDataSyncProvider: Queueing model for data change event', [
            'model_class' => $modelClass,
            'model_id' => $record->id ?? 'unknown',
            'event' => $event
        ]);

        // Queue this model for processing after the transaction completes
        if (!isset($GLOBALS['filament_pending_model_events'])) {
            $GLOBALS['filament_pending_model_events'] = [];
        }

        // For deleted events, we need to handle them differently since the model might not be available later
        if ($event === 'deleted') {
            // For deleted events, dispatch immediately since we won't be able to get a fresh model later
            Log::debug('FilamentDataSyncProvider: Dispatching deleted event immediately', [
                'model_class' => $modelClass,
                'model_id' => $record->id ?? 'unknown'
            ]);

            // Dispatch the event directly
            app(DataChangeEventService::class)->dispatchDataChangeEvent(
                $record,
                $event
            );
            return;
        }

        // Add this event to the queue
        // Use a unique key based on model class and ID to prevent duplicates
        $eventKey = $modelClass . '_' . ($record->id ?? 'unknown') . '_' . $event;
        $GLOBALS['filament_pending_model_events'][$eventKey] = [
            'model' => $record, // Store the model reference
            'event' => $event,
            'model_class' => $modelClass,
            'model_id' => $record->id ?? 'unknown',
            'timestamp' => microtime(true) // Add timestamp for ordering
        ];
    }

    /**
     * Check if the current request is from Filament
     * 
     * @return bool
     */
    private function isFilamentRequest(): bool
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
}
