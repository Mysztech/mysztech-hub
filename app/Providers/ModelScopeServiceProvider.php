<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Builder;

class ModelScopeServiceProvider extends ServiceProvider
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
            __DIR__ . '/../../config/model-scopes.php' => config_path('model-scopes.php'),
        ], 'config');

        // Apply the scopes to all configured models
        $this->applyScopesToModels();
    }

    /**
     * Apply scopes to all configured models
     */
    protected function applyScopesToModels(): void
    {
        $scopedModels = config('model-scopes.scoped_models', []);

        foreach ($scopedModels as $modelClass => $scopes) {
            if (class_exists($modelClass)) {
                // Register global scopes for this model
                $this->registerGlobalScopes($modelClass, $scopes);
            }
        }
    }

    /**
     * Register global scopes for a model
     * 
     * @param string $modelClass
     * @param array $scopes
     * @return void
     */
    protected function registerGlobalScopes(string $modelClass, array $scopes): void
    {
        foreach ($scopes as $scopeClass) {
            if (class_exists($scopeClass)) {
                $modelClass::addGlobalScope(new $scopeClass);
            }
        }
    }
}