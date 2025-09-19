<?php

namespace App\Modules\Frontend\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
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
            // ->login() // Disabled for testing
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Modules/Frontend/Filament/Resources'), for: 'App\\Modules\\Frontend\\Filament\\Resources')
            ->discoverPages(in: app_path('Modules/Frontend/Filament/Pages'), for: 'App\\Modules\\Frontend\\Filament\\Pages')
            ->pages([
                \App\Modules\Frontend\Filament\Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Modules/Frontend/Filament/Widgets'), for: 'App\\Modules\\Frontend\\Filament\\Widgets')
            ->widgets([
                Widgets\FilamentInfoWidget::class,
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
            ])
            ->authMiddleware([
                // Authenticate::class, // Disabled for testing
            ]);
    }
}
