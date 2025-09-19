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
use Illuminate\Bus\Batchable;
use Illuminate\Support\Facades\Log;

use function is_array;

class ScrapeProfilesJob implements ShouldQueue
{
    use Queueable;
    use InteractsWithQueue;
    use SerializesModels;
    use Batchable;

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
        $this->onQueue('default');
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
                $scriptPath      = base_path('app/Modules/Scraper/Assets/Javascript/playwright-public-scraper.js');
                $command         = "LARAVEL_JOB_MODE=1 node {$scriptPath} {$usernamesString}";

                Log::info("Executing batch command: {$command}");

                // Execute the scraper command
                $output = shell_exec($command . ' 2>&1');

                // Log the command execution result
                if ($output === null) {
                    Log::error("Command failed to execute or returned null: {$command}");
                    throw new Exception("Failed to execute scraper command: {$command}");
                }

                Log::info("Command output received, length: " . strlen($output));

                if ($output) {
                    Log::info("Raw scraper output length: " . strlen($output));
                    Log::info("Raw scraper output preview: " . substr($output, 0, 300) . "...");

            // The scraper outputs debug info followed by JSON. Extract the final JSON result
            // Look for the last complete JSON object that contains profile data
            $lines = explode("\n", trim($output));

            // Find the last JSON object (starts with { and ends with })
            $jsonStart = -1;
            $jsonEnd = -1;
            $braceCount = 0;

            for ($i = count($lines) - 1; $i >= 0; $i--) {
                $line = trim($lines[$i]);

                // Count braces to find complete JSON objects
                if (strpos($line, '}') !== false) {
                    $braceCount++;
                    if ($jsonEnd === -1) {
                        $jsonEnd = $i;
                    }
                }

                if (strpos($line, '{') !== false) {
                    $braceCount--;
                    if ($braceCount === 0 && $jsonStart === -1) {
                        $jsonStart = $i;
                        break; // Found the complete JSON object
                    }
                }
            }

            if ($jsonStart !== -1 && $jsonEnd !== -1 && $jsonStart <= $jsonEnd) {
                $jsonString = implode("\n", array_slice($lines, $jsonStart, $jsonEnd - $jsonStart + 1));
            } else {
                $jsonString = '';
            }

            if (empty($jsonString)) {
                Log::error("No JSON found in scraper output");
                Log::error("Full output: " . substr($output, -500));
                throw new Exception("No JSON found in scraper output");
            }

            Log::info("Extracted JSON string: " . substr($jsonString, 0, 200) . "...");

            $results = json_decode($jsonString, true);

            if ($results === null) {
                Log::error("Failed to decode extracted JSON");
                Log::error("JSON string was: " . substr($jsonString, 0, 200));
                Log::error("JSON decode error: " . json_last_error_msg());
                throw new Exception("Scraper returned invalid JSON: " . substr($jsonString, 0, 200));
            }

            if ($results && is_array($results)) {
                Log::info('Profile scraping completed. Processing results...');

                // Handle single profile result from playwright-public-scraper.js
                if (isset($results['username'])) {
                    $profileData = $results;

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
                                'method'           => $profileData['method']           ?? 'public_browser_automation',
                            ],
                        );

                        $successCount++;
                        Log::info("Successfully scraped and stored profile: {$profileData['username']}");

                    } catch (Exception $e) {
                        $errorCount++;
                        $errors[] = $profileData['username'];
                        Log::error("Failed to store profile data for {$profileData['username']}: " . $e->getMessage());
                    }
                } else {
                    // Handle batch results (if using batch scraper)
                    Log::info("Found results for " . count($results) . " profiles");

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
                }
            } else {
                $errorCount = count($this->usernames);
                $errors     = $this->usernames;
                Log::error('Batch scraping failed - invalid JSON response: ' . substr($output, 0, 500));
                throw new Exception("Scraper returned invalid results: " . substr($output, 0, 200));
            }
            } else {
                $errorCount = count($this->usernames);
                $errors     = $this->usernames;
                Log::error('Batch scraping script failed to execute - no output received');
                Log::error("Command was: {$command}");
                throw new Exception("Scraper script failed to execute or returned no output");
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
