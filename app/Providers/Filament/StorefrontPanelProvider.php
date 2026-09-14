<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;

class StorefrontPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('storefront')
            ->path('order')
            ->topNavigation()
            ->favicon(asset('images/favicon.png'))
            ->brandLogo(asset('images/logo_horizontal_dark.png'))
            ->darkModeBrandLogo(asset('images/logo_horizontal.png'))
            ->brandLogoHeight('2.8rem')
            ->maxContentWidth(Width::Full)
            ->renderHook(
                PanelsRenderHook::TOPBAR_START,
                fn (): string => Blade::render('
                    <style>
                        .fi-topbar-open-sidebar-btn,
                        .fi-topbar-close-sidebar-btn { display: none !important; }
                    </style>
                    <div class="lg:hidden flex items-center">
                        <img src="{{ asset(\'images/logo_horizontal_dark.png\') }}" class="dark:hidden h-8" />
                        <img src="{{ asset(\'images/logo_horizontal.png\') }}" class="hidden dark:block h-8" />
                    </div>
                ')
            )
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
            ->discoverPages(in: app_path('Filament/Storefront/Pages'), for: 'App\Filament\Storefront\Pages')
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
            ]);
    }
}
