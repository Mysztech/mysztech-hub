<?php

namespace App\Providers\Filament;

// use Caresome\FilamentAuthDesigner\AuthDesignerPlugin;
use Caresome\FilamentAuthDesigner\Data\AuthPageConfig;
use Caresome\FilamentAuthDesigner\Enums\MediaPosition;
use App\Filament\Customer\Pages\Register;
use App\Filament\Pages\Login;
use App\Http\Middleware\CheckCompanyBanned;
use App\Http\Middleware\CheckRouteAccess;
use Awcodes\StickyHeader\StickyHeaderPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Js;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use pxlrbt\FilamentEnvironmentIndicator\EnvironmentIndicatorPlugin;
use pxlrbt\FilamentSpotlight\SpotlightPlugin;

class CustomerPanelProvider extends PanelProvider
{
    public function boot(): void
    {

        FilamentAsset::registerScriptData([
            'reverb' => [
                'appKey' => env('VITE_REVERB_APP_KEY'),
            ],
        ]);

        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_START,
            fn(): string => Blade::render('<div data-user-id="{{ auth()->id() }}" data-route-name="{{ Route::currentRouteName() }}"</div>'),
        );

        FilamentAsset::register([
            Js::make('role-change-listener', __DIR__ . '/../../../resources/js/listeners/roleChangeListener.js')->module(),
        ]);
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('customer')
            ->path('')
            ->authGuard('web')
            ->login(Login::class)
            ->passwordReset()
            ->globalSearch(false)
            // ->registration(Register::class)
            ->databaseNotifications()
            ->sidebarCollapsibleOnDesktop()
            ->favicon(asset('images/favicon.png'))
            ->brandLogo(asset('images/logo_horizontal_dark.png'))
            ->darkModeBrandLogo(asset('images/logo_horizontal.png'))
            ->brandLogoHeight('2.8rem')
            ->maxContentWidth(Width::Full)
            ->sidebarWidth('16rem')
            ->unsavedChangesAlerts(! app()->environment('local'))
            ->databaseTransactions()
            ->resourceCreatePageRedirect('index')
            ->resourceEditPageRedirect('index')
            ->spa(hasPrefetching: true)
            ->colors([
                'primary' => [
                    50 => '#fff0e5',
                    100 => '#ffddc5',
                    200 => '#ffc19c',
                    300 => '#ffa06a',
                    400 => '#fe7933',
                    500 => '#fc671e',
                    600 => '#e05a18', // darker for light mode text
                    700 => '#c4370a',
                    800 => '#9b2b0e',
                    900 => '#7c2510',
                    950 => '#431005',
                ],
                'white' => '#FFFFFF',
                'orange' => '#ff7c05',
                'cyan' => Color::Cyan,
                'danger' => Color::Rose,
                'info' => [
                    50 => 'oklch(0.969 0.015 12.422)',
                    100 => 'oklch(0.941 0.03 12.58)',
                    200 => 'oklch(0.892 0.058 10.001)',
                    300 => 'oklch(0.81 0.117 11.638)',
                    400 => 'oklch(0.712 0.194 13.428)',
                    500 => 'oklch(0.208 0.087 265.46)',
                    600 => 'oklch(0.186 0.088 265.12)',
                    700 => 'oklch(0.164 0.082 264.89)',
                    800 => 'oklch(0.142 0.074 265.23)',
                    900 => 'oklch(0.12 0.062 265.45)',
                    950 => 'oklch(0.091 0.048 265.67)',
                ],
                'success' => Color::Green,
                'warning' => Color::Orange,
                'gray' => [
                    50 => '246, 248, 252',
                    100 => '243, 244, 246',
                    200 => '229, 231, 235',
                    300 => '209, 213, 219',
                    400 => '156, 163, 175',
                    500 => '107, 114, 128',
                    600 => '75, 85, 99',
                    700 => '55, 65, 81',
                    800 => '31, 41, 55',
                    900 => '17, 24, 39',
                    950 => '3, 7, 18',
                ],
            ])
            ->viteTheme('resources/css/filament/customer/theme.css')
            ->discoverResources(in: app_path('Filament/Customer/Resources'), for: 'App\Filament\Customer\Resources')
            ->discoverPages(in: app_path('Filament/Customer/Pages'), for: 'App\Filament\Customer\Pages')
            ->discoverWidgets(in: app_path('Filament/Customer/Widgets'), for: 'App\Filament\Customer\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Dashboard')
                    ->icon('fas-home'),
                NavigationGroup::make()
                    ->label('Items')
                    ->icon('fas-list')
                    ->collapsed(),
                NavigationGroup::make()
                    ->label('Inventory')
                    ->icon('fas-warehouse')
                    ->collapsed(),
                NavigationGroup::make()
                    ->label('Employee')
                    ->icon('fas-id-card')
                    ->collapsed(),
                NavigationGroup::make()
                    ->label('Outlet')
                    ->icon('fas-building')
                    ->collapsed(),
                NavigationGroup::make()
                    ->label('Report')
                    ->icon('fas-chart-bar')
                    ->collapsed(),
                NavigationGroup::make()
                    ->label('Settings')
                    ->icon('fas-cog')
                    ->collapsed(),
                NavigationGroup::make()
                    ->label('Logs')
                    ->icon('fas-arrows-turn-to-dots')
                    ->collapsed(),
            ])
            ->plugins([



                StickyHeaderPlugin::make(),

                SpotlightPlugin::make(),

                EnvironmentIndicatorPlugin::make()
                    ->visible(true)
                    ->showDebugModeWarningInProduction()
                    ->showDebugModeWarning(),

            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                CheckCompanyBanned::class,
                CheckRouteAccess::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
