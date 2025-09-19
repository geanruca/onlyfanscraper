<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Profile;
use App\Modules\Scraper\Contracts\OnlyFansScraperInterface;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Job for scraping OnlyFans profiles asynchronously
 *
 * This job handles the scraping of individual profiles using the
 * configured scraper service and stores the results in the database.
 */
class ScrapeProfile implements ShouldQueue
{
    use Queueable;

    public int $timeout = 300; // 5 minutes timeout
    public int $tries = 3; // Retry up to 3 times

    /**
     * Create a new job instance.
     *
     * @param string $username The username to scrape
     * @param string|null $priority Job priority ('high', 'normal', 'low')
     */
    public function __construct(
        public string $username,
        public ?string $priority = 'normal'
    ) {
        // Set queue based on priority
        $this->onQueue(match($priority) {
            'high' => 'high',
            'low' => 'low',
            default => 'normal'
        });
    }

    /**
     * Execute the job.
     */
    public function handle(OnlyFansScraperInterface $scraper): void
    {
        Log::info("Starting async scraping for profile: {$this->username}", [
            'priority' => $this->priority,
            'job_id' => $this->job?->getJobId()
        ]);

        try {
            // Check if profile was recently scraped to avoid unnecessary work
            $recentlyScraped = Profile::where('username', $this->username)
                ->where('scraped_at', '>', now()->subHours(1))
                ->exists();

            if ($recentlyScraped) {
                Log::info("Profile {$this->username} was recently scraped, skipping");
                return;
            }

            // Scrape the profile
            $profileData = $scraper->scrapeProfile($this->username);

            if (empty($profileData['name']) && empty($profileData['bio']) && $profileData['likes'] === 0) {
                Log::warning("Empty profile data received for {$this->username}, skipping database update");
                return;
            }

            // Update or create the profile in database
            $profile = Profile::updateOrCreate(
                ['username' => $this->username],
                [
                    'name' => $profileData['name'] ?? null,
                    'bio' => $profileData['bio'] ?? null,
                    'likes' => $profileData['likes'] ?? 0,
                    'followers' => $profileData['followers'] ?? 0,
                    'posts' => $profileData['posts'] ?? 0,
                    'verified' => $profileData['verified'] ?? false,
                    'is_public' => $profileData['is_public'] ?? true,
                    'is_private' => $profileData['is_private'] ?? false,
                    'page_title' => $profileData['page_title'] ?? null,
                    'meta_description' => $profileData['meta_description'] ?? null,
                    'scraped_at' => now(),
                    'method' => $profileData['method'] ?? 'async_job'
                ]
            );

            $action = $profile->wasRecentlyCreated ? 'created' : 'updated';
            Log::info("Profile {$this->username} {$action} successfully", [
                'likes' => $profileData['likes'] ?? 0,
                'followers' => $profileData['followers'] ?? 0,
                'name' => $profileData['name'] ?? 'N/A'
            ]);

        } catch (Exception $e) {
            Log::error("Failed to scrape profile {$this->username}", [
                'error' => $e->getMessage(),
                'priority' => $this->priority,
                'job_id' => $this->job?->getJobId()
            ]);

            throw $e; // Re-throw to mark job as failed
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Exception $exception): void
    {
        Log::error("ScrapeProfile job failed permanently for {$this->username}", [
            'error' => $exception->getMessage(),
            'priority' => $this->priority,
            'job_id' => $this->job?->getJobId()
        ]);

        // Could implement retry logic or notification here
    }
}
