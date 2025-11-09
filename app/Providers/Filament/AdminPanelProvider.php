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
use RickDBCN\FilamentEmail\FilamentEmail;
use Filament\Support\Colors\Color;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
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
            ->spa(hasPrefetching: true)
            ->colors([
                'primary' => '#26648E',
                'white' => '#FFFFFF',
                'orange' => '#ff7c05',
                'purple' => [
                    50 => '250, 245, 255',
                    100 => '243, 232, 255',
                    200 => '233, 213, 255',
                    300 => '216, 180, 254',
                    400 => '196, 144, 254',
                    500 => '168, 85, 247',
                    600 => '147, 51, 234',
                    700 => '126, 34, 206',
                    800 => '107, 33, 168',
                    900 => '88, 28, 135',
                    950 => '59, 7, 100',
                ],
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
                // Widgets\AccountWidget::class,
                // Widgets\FilamentInfoWidget::class,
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
                // FilamentEmail::make(),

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
