<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\ScrapeProfile;
use App\Models\Profile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Command to schedule profile scraping jobs based on different criteria
 *
 * This command schedules scraping jobs for:
 * - High-profile accounts (100k+ likes): every 24 hours
 * - Regular accounts: every 72 hours
 * - New/unknown accounts: immediately with high priority
 */
class ScheduleProfileScraping extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'scraper:schedule-profiles
                            {--force : Force scheduling regardless of timing}
                            {--limit=50 : Maximum profiles to schedule per run}';

    /**
     * The console command description.
     */
    protected $description = 'Schedule profile scraping jobs based on priority and timing rules';

    /**
     * High-profile threshold (100k+ likes)
     */
    private const HIGH_PROFILE_LIKES_THRESHOLD = 100000;

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔍 Starting profile scraping scheduler...');

        $force = $this->option('force');
        $limit = (int) $this->option('limit');

        $this->scheduleHighProfileScraping($force, $limit);
        $this->scheduleRegularProfileScraping($force, $limit);
        $this->scheduleNewProfileScraping($limit);

        $this->info('✅ Profile scraping scheduling completed!');
    }

    /**
     * Schedule scraping for high-profile accounts (100k+ likes, every 24h)
     */
    private function scheduleHighProfileScraping(bool $force, int $limit): void
    {
        $this->info('📊 Scheduling high-profile accounts (100k+ likes, 24h interval)...');

        $query = Profile::where('likes', '>=', self::HIGH_PROFILE_LIKES_THRESHOLD);

        if (!$force) {
            $query->where(function ($q) {
                $q->whereNull('scraped_at')
                  ->orWhere('scraped_at', '<', now()->subHours(24));
            });
        }

        $highProfiles = $query->limit($limit)->get();

        $this->info("Found {$highProfiles->count()} high-profile accounts to scrape");

        foreach ($highProfiles as $profile) {
            ScrapeProfile::dispatch($profile->username, 'high');
            $this->line("  📋 Scheduled high-priority scraping: @{$profile->username} ({$profile->likes} likes)");
        }

        Log::info('Scheduled high-profile scraping', [
            'count' => $highProfiles->count(),
            'force' => $force
        ]);
    }

    /**
     * Schedule scraping for regular accounts (every 72h)
     */
    private function scheduleRegularProfileScraping(bool $force, int $limit): void
    {
        $this->info('📊 Scheduling regular-profile accounts (72h interval)...');

        $query = Profile::where('likes', '<', self::HIGH_PROFILE_LIKES_THRESHOLD);

        if (!$force) {
            $query->where(function ($q) {
                $q->whereNull('scraped_at')
                  ->orWhere('scraped_at', '<', now()->subHours(72));
            });
        }

        $regularProfiles = $query->limit($limit)->get();

        $this->info("Found {$regularProfiles->count()} regular-profile accounts to scrape");

        foreach ($regularProfiles as $profile) {
            ScrapeProfile::dispatch($profile->username, 'normal');
            $this->line("  📋 Scheduled normal-priority scraping: @{$profile->username} ({$profile->likes} likes)");
        }

        Log::info('Scheduled regular-profile scraping', [
            'count' => $regularProfiles->count(),
            'force' => $force
        ]);
    }

    /**
     * Schedule scraping for new profiles that haven't been scraped yet
     */
    private function scheduleNewProfileScraping(int $limit): void
    {
        $this->info('🆕 Scheduling new profiles (never scraped)...');

        $newProfiles = Profile::whereNull('scraped_at')
            ->orWhere('scraped_at', '<', now()->subHours(168)) // Older than 1 week
            ->limit($limit)
            ->get();

        $this->info("Found {$newProfiles->count()} new/very old profiles to scrape");

        foreach ($newProfiles as $profile) {
            ScrapeProfile::dispatch($profile->username, 'high');
            $this->line("  📋 Scheduled high-priority scraping: @{$profile->username} (new/very old)");
        }

        Log::info('Scheduled new-profile scraping', [
            'count' => $newProfiles->count()
        ]);
    }
}
