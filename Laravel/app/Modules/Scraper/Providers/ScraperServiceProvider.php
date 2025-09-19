<?php

namespace App\Modules\Scraper\Providers;

use App\Modules\Scraper\Contracts\CloudflareBypassInterface;
use App\Modules\Scraper\Contracts\OnlyFansScraperInterface;
use App\Modules\Scraper\Contracts\ProfileParserInterface;
use App\Modules\Scraper\Services\CloudflareBypass;
use App\Modules\Scraper\Services\OnlyFansScraper;
use App\Modules\Scraper\Services\ProfileParser;
use Illuminate\Support\ServiceProvider;

class ScraperServiceProvider extends ServiceProvider
{
    public function register() : void
    {
        $this->app->singleton(ProfileParserInterface::class, ProfileParser::class);
        $this->app->singleton(CloudflareBypassInterface::class, CloudflareBypass::class);
        $this->app->singleton(OnlyFansScraperInterface::class, OnlyFansScraper::class);
    }

    public function boot() : void
    {
        //
    }
}
