<?php

namespace App\Providers;

use App\Database\PostgresConnection;
use App\Http\Responses\LogoutResponse;
use App\Listeners\UpdateImportProcessingStatus;
use Filament\Actions\Imports\Events\ImportCompleted;
use Filament\Actions\Imports\Events\ImportStarted;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as ContractsLogoutResponse;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\Entry;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\View\Components\ModalComponent;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ContractsLogoutResponse::class, LogoutResponse::class);

        // Use a custom pgsql connection that keeps real PHP bool bindings as
        // 'true'/'false' strings instead of Laravel's default (int) 0/1 --
        // see App\Database\PostgresConnection for why this is needed once
        // PDO::ATTR_EMULATE_PREPARES is enabled for Postgres.
        Connection::resolverFor('pgsql', function ($connection, $database, $prefix, $config) {
            return new PostgresConnection($connection, $database, $prefix, $config);
        });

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

        // Register the PusherTriggerLogServiceProvider
        // This provider listens for every broadcast (Pusher/Reverb) trigger
        // the app fires and records it for auditing in the admin panel.
        $this->app->register(PusherTriggerLogServiceProvider::class);

        // Register the ErrorLogServiceProvider
        // This provider copies every server-side error (reported exceptions and
        // Log::error() calls) into the error_logs table for the admin panel.
        $this->app->register(ErrorLogServiceProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('online-ordering', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        RateLimiter::for('online-order-tracking', function (Request $request) {
            $token = (string) $request->route('publicToken');

            return [
                Limit::perMinute(30)->by('online-order-tracking:token:'.$token),
                Limit::perMinute(120)->by('online-order-tracking:ip:'.$request->ip()),
            ];
        });

        Gate::define('viewApiDocs', function (User $user) {
            return true;
        });

        // Keep imports.processing_status in step with Filament's queued import lifecycle.
        Event::listen(ImportStarted::class, [UpdateImportProcessingStatus::class, 'handleStarted']);
        Event::listen(ImportCompleted::class, [UpdateImportProcessingStatus::class, 'handleCompleted']);

        Table::configureUsing(fn (Table $table) => $table->defaultDateDisplayFormat('d/m/Y'));

        Table::configureUsing(function (Table $table): void {
            $table
                ->filtersLayout(FiltersLayout::Modal)
                ->persistSortInSession()
                ->persistSearchInSession()
                ->persistFiltersInSession()
                ->paginationPageOptions([10, 50, 100])
                ->striped();
        });

        TextColumn::configureUsing(function (TextColumn $textColumn): void {
            $textColumn
                ->placeholder('N/A');
        });

        Column::configureUsing(function (Column $column): void {
            $column
                ->placeholder('N/A');
        });

        Entry::configureUsing(function (Entry $entry): void {
            $entry
                ->placeholder('N/A');
        });

        FileUpload::configureUsing(function (FileUpload $fileUpload): void {
            $fileUpload
                ->maxSize(10000) // 10MB
                ->acceptedFileTypes([
                    'image/jpeg',
                    'image/png',
                    'application/pdf',
                    'application/msword',
                    'application/vnd.ms-excel',
                    'text/csv',
                    'text/plain',
                ]);
        });

        TextInput::configureUsing(function (TextInput $input): void {
            $input->maxLength(function (TextInput $component) {
                $inputMode = $component->getInputMode();

                if ($inputMode !== 'numeric' && $inputMode !== 'decimal') {
                    return 255;
                }

                return null;
            });
        });

        ModalComponent::closedByClickingAway(false);

        FilamentAsset::register([
            Js::make('scroll', __DIR__.'/../../resources/js/scroll.js'),
        ]);
    }
}
