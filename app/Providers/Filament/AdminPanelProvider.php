<?php

namespace App\Providers\Filament;

use DiogoGPinto\AuthUIEnhancer\AuthUIEnhancerPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Widgets;
use FilipFonal\FilamentLogManager\FilamentLogManager;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use pxlrbt\FilamentEnvironmentIndicator\EnvironmentIndicatorPlugin;
use pxlrbt\FilamentSpotlight\SpotlightPlugin;
use RickDBCN\FilamentEmail\FilamentEmail;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->login()
            ->databaseNotifications()
            ->sidebarCollapsibleOnDesktop()
            ->favicon(asset('images/favicon.png'))
            ->brandLogo(asset('images/logo_horizontal.png'))
            ->brandLogoHeight('2.8rem')
            ->maxContentWidth(Width::Full)
            ->sidebarWidth('16rem')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->unsavedChangesAlerts(! app()->environment('local'))
            ->databaseTransactions()
            ->resourceCreatePageRedirect('index')
            ->resourceEditPageRedirect('index')
            //->spa(hasPrefetching: true)
            ->colors([
                'primary' => Color::Blue,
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
                'success' => Color::Emerald,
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
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\Filament\Admin\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\Filament\Admin\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\Filament\Admin\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
                \App\Filament\Admin\Widgets\SystemOverviewStats::class,
            ])
            ->plugins([
                AuthUIEnhancerPlugin::make()
                    ->showEmptyPanelOnMobile(false)
                    ->formPanelPosition('right')
                    ->formPanelWidth('50%')
                    ->mobileFormPanelPosition()
                    ->emptyPanelBackgroundImageUrl(asset('images/bg-auth3.png'))
                    ->emptyPanelBackgroundImageOpacity('90%')
                    ->emptyPanelBackgroundColor(Color::Gray, '700'),
                // FilamentLogManager::make(),
                FilamentEmail::make(),

                SpotlightPlugin::make(),

                EnvironmentIndicatorPlugin::make()
                    ->visible(true)
                    ->showDebugModeWarningInProduction()
                    ->showDebugModeWarning(),

            ])
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Dashboard')
                    ->icon('heroicon-o-home'),
                NavigationGroup::make()
                    ->label('Items')
                    ->icon('heroicon-o-shopping-bag'),
                NavigationGroup::make()
                    ->label('Employee')
                    ->icon('heroicon-o-identification'),
                NavigationGroup::make()
                    ->label('Outlet')
                    ->icon('heroicon-o-building-office'),
                NavigationGroup::make()
                    ->label('Report')
                    ->icon('heroicon-o-chart-bar'),
                NavigationGroup::make()
                    ->label('Settings')
                    ->icon('heroicon-o-adjustments-horizontal'),
                NavigationGroup::make()
                    ->label('System')
                    ->icon('heroicon-o-cog-6-tooth'),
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
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
