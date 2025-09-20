<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: \dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) : void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) : void {
        //
    })
    ->withSchedule(function (\Illuminate\Console\Scheduling\Schedule $schedule) {
        // Schedule daily scraping of popular profiles (>100k likes)
        $schedule->command('scraper:scrape-profiles --type=popular')
            ->daily()
            ->at('02:00')
            ->withoutOverlapping()
            ->runInBackground()
            ->description('Daily scraping of popular profiles (>100k likes)');

        // Schedule scraping of regular profiles (<=100k likes) every 72 hours
        // Cron expression: run at 03:00 every 3 days (0 3 */3 * *)
        $schedule->command('scraper:scrape-profiles --type=regular')
            ->cron('0 3 */3 * *')
            ->withoutOverlapping()
            ->runInBackground()
            ->description('Scrape regular profiles (<=100k likes) every 72 hours');
    })
    ->create();
