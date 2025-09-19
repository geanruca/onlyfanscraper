<?php

namespace App\Modules\ProxyHttp\Providers;

use App\Modules\ProxyHttp\Contracts\HttpClientInterface;
use App\Modules\ProxyHttp\Contracts\ProxyManagerInterface;
use App\Modules\ProxyHttp\Contracts\UserAgentManagerInterface;
use App\Modules\ProxyHttp\Services\HttpClient;
use App\Modules\ProxyHttp\Services\ProxyManager;
use App\Modules\ProxyHttp\Services\UserAgentManager;
use Illuminate\Support\ServiceProvider;

class ProxyHttpServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register() : void
    {
        // Register interfaces with their implementations
        $this->app->singleton(UserAgentManagerInterface::class, UserAgentManager::class);
        $this->app->singleton(ProxyManagerInterface::class, ProxyManager::class);
        $this->app->singleton(HttpClientInterface::class, HttpClient::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot() : void
    {
        //
    }
}
