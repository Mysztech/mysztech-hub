<?php

namespace App\Providers;

use App\Services\DataChangeEventService;
use App\Services\ExportQueryService;
use App\Services\PendingChangesService;
use Illuminate\Support\ServiceProvider;

class PendingChangesServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Register the PendingChangesService as a singleton
        $this->app->singleton(PendingChangesService::class, function ($app) {
            return new PendingChangesService();
        });

        // Register the DataChangeEventService as a singleton
        $this->app->singleton(DataChangeEventService::class, function ($app) {
            return new DataChangeEventService();
        });

        // Register other services here as needed
     
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
