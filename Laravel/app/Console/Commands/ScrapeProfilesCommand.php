<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\ScrapeProfilesJob;
use App\Models\Profile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Command to scrape profiles with configurable filtering (popular/regular)
 */
class ScrapeProfilesCommand extends Command
{
    protected $signature = 'scraper:scrape-profiles
                            {--type=popular : Type of profiles to scrape (popular/regular)}';
    protected $description = 'Scrape profiles based on type (popular: >100k likes, regular: <=100k likes)';

    public function handle(): int
    {
        $type = $this->option('type');

        if (!in_array($type, ['popular', 'regular'])) {
            $this->error('Invalid type. Use --type=popular or --type=regular');
            return self::FAILURE;
        }

        $this->info("🔥 Scraping {$type} profiles (" . ($type === 'popular' ? '>100k likes' : '<=100k likes') . ")");

        $profiles = $this->getProfilesByType($type);

        if ($profiles->isEmpty()) {
            $this->warn("No {$type} profiles found to scrape.");
            return self::SUCCESS;
        }

        $this->info("📊 Found {$profiles->count()} profiles to scrape");
        $this->scrapeProfiles($profiles, $type);
        return self::SUCCESS;
    }

    private function getProfilesByType(string $type): mixed
    {
        if ($type === 'popular') {
            return Profile::where('likes', '>', 100000)
                ->orderBy('likes', 'desc')
                ->get();
        }

        return Profile::where('likes', '<=', 100000)
            ->where(function ($query) {
                $query->whereNull('scraped_at')
                      ->orWhere('scraped_at', '<', now()->subHours(72));
            })
            ->orderBy('scraped_at', 'asc')
            ->limit(100)
            ->get();
    }

    private function scrapeProfiles($profiles, string $type): void
    {
        $usernames = $profiles->pluck('username')->toArray();
        $batches = array_chunk($usernames, 10);

        foreach ($batches as $index => $batch) {
            $batchNum = $index + 1;
            $batchName = ucfirst($type) . " Profiles Batch {$batchNum}/" . count($batches);
            $notificationId = $type . '-scrape-' . now()->format('Y-m-d') . "-{$batchNum}";

            ScrapeProfilesJob::dispatch($batch, $notificationId, $batchName);

            Log::info("Dispatched {$type} profiles batch", [
                'batch' => $batchNum,
                'usernames' => $batch,
            ]);
        }

        $this->info("✅ Dispatched " . count($batches) . " {$type} profile batches");
    }
}
