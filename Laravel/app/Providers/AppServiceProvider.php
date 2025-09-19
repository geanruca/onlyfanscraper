<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Horizon\Horizon;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register() : void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot() : void
    {
        // Configure Horizon authentication
        Horizon::auth(function ($request) {
            // Allow access in local/development environment
            if (app()->environment('local')) {
                return true;
            }

            // For production, you might want to check for admin user
            // return auth()->check() && auth()->user()->isAdmin();
            /** @phpstan-ignore method.notFound */
            return auth()->check();
        });
    }
}
