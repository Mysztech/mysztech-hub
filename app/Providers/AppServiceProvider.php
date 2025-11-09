<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register the DataSyncServiceProvider
        // This provider handles model events (created, updated, deleted) for all models
        // configured in config/data-sync.php and dispatches data change events
        // using the DataChangeEventService.
        //
        // Note: The DataChangeEventService itself is registered as a singleton
        // in the ServiceServiceProvider, which is needed for this provider to work.
        $this->app->register(DataSyncServiceProvider::class);

        // Register the FilamentDataSyncProvider
        // This provider handles data change events for models saved through Filament
        // ensuring that relationships are properly loaded before dispatching events
        $this->app->register(FilamentDataSyncProvider::class);

        // Register the ModelScopeServiceProvider
        // This provider applies global scopes to models based on the configuration
        // in config/model-scopes.php, centralizing the model scoping logic.
        $this->app->register(ModelScopeServiceProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
