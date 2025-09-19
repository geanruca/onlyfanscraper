<?php

namespace App\Jobs;

use App\Models\Profile;

use function count;

use Exception;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

use function is_array;

class ScrapeProfilesJob implements ShouldQueue
{
    use Queueable;
    use InteractsWithQueue;
    use SerializesModels;

    public int $timeout = 300; // 5 minutes timeout per profile
    public int $tries   = 3;

    /**
     * @param array<int, string> $usernames
     */
    public function __construct(
        public array $usernames,
        public ?string $notificationId = null,
        public ?string $batchName = null,
    ) {
        $this->onQueue('profile_scraper');
    }

    /**
     * Execute the job.
     */
    public function handle() : void
    {
        try {
            $totalProfiles = count($this->usernames);
            $successCount  = 0;
            $errorCount    = 0;
            $errors        = [];

            Log::info("Starting scraping for {$totalProfiles} profiles", [
                'usernames'  => $this->usernames,
                'batch_name' => $this->batchName,
            ]);

            // Use optimized batch scraping with single Playwright instance
            try {
                Log::info('Starting batch scraping with optimized Playwright scraper');

                $usernamesString = implode(' ', array_map('escapeshellarg', $this->usernames));
                $scriptPath      = base_path('playwright-batch-scraper.js');
                $command         = "node {$scriptPath} {$usernamesString}";

                Log::info("Executing batch command: {$command}");
                $output = shell_exec($command . ' 2>&1');

                if ($output) {
                    $results = json_decode($output, true);

                    if ($results && is_array($results)) {
                        Log::info('Batch scraping completed. Processing results...');

                        foreach ($this->usernames as $username) {
                            if (isset($results[$username]) && !empty($results[$username]['username'])) {
                                $profileData = $results[$username];

                                // Store profile data in database
                                try {
                                    $profile = Profile::updateOrCreate(
                                        ['username' => $profileData['username']],
                                        [
                                            'name'             => $profileData['name']             ?? null,
                                            'bio'              => $profileData['bio']              ?? null,
                                            'likes'            => $profileData['likes']            ?? 0,
                                            'followers'        => $profileData['followers']        ?? 0,
                                            'posts'            => $profileData['posts']            ?? 0,
                                            'verified'         => $profileData['verified']         ?? false,
                                            'is_public'        => $profileData['is_public']        ?? true,
                                            'is_private'       => $profileData['is_private']       ?? false,
                                            'page_title'       => $profileData['page_title']       ?? null,
                                            'meta_description' => $profileData['meta_description'] ?? null,
                                            'scraped_at'       => $profileData['scraped_at']       ?? now(),
                                            'method'           => $profileData['method']           ?? 'batch_browser_automation',
                                        ],
                                    );

                                    $successCount++;
                                    Log::info("Successfully scraped and stored profile: {$username}");

                                } catch (Exception $e) {
                                    $errorCount++;
                                    $errors[] = $username;
                                    Log::error("Failed to store profile data for {$username}: " . $e->getMessage());
                                }
                            } else {
                                $errorCount++;
                                $errors[] = $username;
                                $errorMsg = isset($results[$username]['error']) ? $results[$username]['error'] : 'No data returned';
                                Log::warning("Failed to scrape profile: {$username} - {$errorMsg}");
                            }
                        }
                    } else {
                        $errorCount = count($this->usernames);
                        $errors     = $this->usernames;
                        Log::error('Batch scraping failed - invalid JSON response: ' . substr($output, 0, 500));
                    }
                } else {
                    $errorCount = count($this->usernames);
                    $errors     = $this->usernames;
                    Log::error('Batch scraping script failed to execute');
                }
            } catch (Exception $e) {
                $errorCount = count($this->usernames);
                $errors     = $this->usernames;
                Log::error('Exception during batch scraping: ' . $e->getMessage());
            }

            Log::info('Scraping completed', [
                'total'      => $totalProfiles,
                'success'    => $successCount,
                'errors'     => $errorCount,
                'batch_name' => $this->batchName,
            ]);

            // Send completion notification
            if ($errorCount === 0) {
                $notification = Notification::make()
                    ->title('Scraping Completed Successfully')
                    ->body("Successfully scraped all {$successCount} profile(s).")
                    ->success();

                if ($this->notificationId) {
                    $notification->id($this->notificationId);
                }

                $notification->send();
            } elseif ($successCount > 0) {
                $notification = Notification::make()
                    ->title('Scraping Completed with Errors')
                    ->body("Successfully scraped {$successCount} out of {$totalProfiles} profile(s). {$errorCount} profile(s) failed: " . implode(', ', $errors))
                    ->warning();

                if ($this->notificationId) {
                    $notification->id($this->notificationId);
                }

                $notification->send();
            } else {
                $notification = Notification::make()
                    ->title('Scraping Failed')
                    ->body("Failed to scrape all {$totalProfiles} profile(s). Errors: " . implode(', ', $errors))
                    ->danger();

                if ($this->notificationId) {
                    $notification->id($this->notificationId);
                }

                $notification->send();
            }
        } catch (Exception $e) {
            Log::error('Failed to scrape profiles: ' . $e->getMessage());

            $notification = Notification::make()
                ->title('Scraping Failed')
                ->body("Failed to scrape profiles: {$e->getMessage()}")
                ->danger();

            if ($this->notificationId) {
                $notification->id($this->notificationId);
            }

            $notification->send();

            throw $e;
        }
    }
}
