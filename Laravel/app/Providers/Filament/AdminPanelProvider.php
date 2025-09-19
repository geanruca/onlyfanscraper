<?php

namespace App\Providers\Filament;

use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Enums\MaxWidth;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel) : Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            // ->login() // Removed to skip authentication
            ->colors([
                'primary' => [
                    50  => '248, 250, 252',
                    100 => '225, 228, 232',
                    200 => '171, 175, 186',
                    300 => '106, 115, 125',
                    400 => '115, 115, 115',
                    500 => '179, 146, 240',
                    600 => '66, 161, 255',
                    700 => '34, 197, 94',
                    800 => '249, 117, 131',
                    900 => '13, 14, 18',
                    950 => '28, 29, 34',
                ],
            ])
            ->darkMode()
            ->defaultThemeMode(ThemeMode::Dark)
            ->favicon(asset('favicon.ico'))
            ->theme(asset('css/filament/admin/theme.css'))
            ->maxContentWidth(MaxWidth::Full)
            ->discoverResources(in: app_path('Modules/Frontend/Filament/Resources'), for: 'App\\Modules\\Frontend\\Filament\\Resources')
            ->discoverPages(in: app_path('Modules/Frontend/Filament/Pages'), for: 'App\\Modules\\Frontend\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Modules/Frontend/Filament/Widgets'), for: 'App\\Modules\\Frontend\\Filament\\Widgets')
            ->widgets([
                \App\Modules\Frontend\Filament\Widgets\OnlyFansInfoWidget::class,
                \App\Modules\Frontend\Filament\Widgets\OnlyFansStatsOverview::class,
                \App\Modules\Frontend\Filament\Widgets\BatchProgressWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ]);
        // ->authMiddleware([ // Removed to skip authentication
        //     Authenticate::class,
        // ]);
    }
}
