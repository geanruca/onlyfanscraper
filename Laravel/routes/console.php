<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule profile scraping commands
Artisan::command('schedule:run', function () {
    // This will be called by the system cron job
    $this->info('Running scheduled commands...');

    // Schedule profile scraping every 6 hours
    if (now()->hour % 6 === 0) {
        Artisan::call('scraper:schedule-profiles', ['--limit' => 25]);
        $this->info('Profile scraping scheduled');
    }

    // Clean up old jobs every day at midnight
    if (now()->hour === 0) {
        Artisan::call('queue:prune-batches', ['--hours' => 48]);
        Artisan::call('queue:prune-failed', ['--hours' => 168]); // 7 days
        $this->info('Queue cleanup completed');
    }
})->describe('Run scheduled commands including profile scraping');
