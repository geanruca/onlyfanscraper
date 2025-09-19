<?php

namespace App\Jobs;

use Exception;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class DiscoverNewProfilesJob implements ShouldQueue
{
    use Queueable;
    use InteractsWithQueue;
    use SerializesModels;

    public int $timeout = 1800; // 30 minutes timeout
    public int $tries   = 1; // Only try once for discovery

    public function __construct(
        public int $targetCount = 10,
        public ?string $notificationId = null,
    ) {
        $this->onQueue('default');
    }

    /**
     * Execute the job.
     */
    public function handle() : void
    {
        try {
            Log::info("Starting discovery of {$this->targetCount} new profiles");

            // Use the same service as the CLI script
            /** @var \App\Modules\Scraper\Services\JavascriptScraperRunner $jsScraper */
            $jsScraper = app(\App\Modules\Scraper\Services\JavascriptScraperRunner::class);

            Log::info("JavaScript scraper service initialized for discovery");

            // Step 1: Always use OFTV profile which we know has many usernames for discovery
            Log::info("Step 1: Using @oftv profile for discovery (it has the most usernames)");

            $existingProfile = \App\Models\Profile::where('username', 'oftv')->first();
            if (!$existingProfile) {
                Log::error("OFTV profile not found in database - cannot perform discovery");
                    $notification = Notification::make()
                    ->title('Discovery Failed')
                    ->body('OFTV profile not found in database. Please scrape @oftv first.')
                    ->danger();

                    if ($this->notificationId) {
                        $notification->id($this->notificationId);
                    }

                    $notification->send();
                return;
            }


            $sourceUsername = $existingProfile->username;
            Log::info("=== DISCOVERY DEBUG ===");
            Log::info("Using existing profile @{$sourceUsername} to discover new usernames");
            Log::info("Source profile data: likes={$existingProfile->likes}, followers={$existingProfile->followers}");

            // Step 2: Scrape the existing profile to find ALL usernames mentioned on it
            Log::info("Step 2: Scraping @{$sourceUsername} to discover usernames with scrolling");

            $scriptPath = base_path('app/Modules/Scraper/Assets/Javascript/playwright-public-scraper.js');
            $discoveryCommand = "LARAVEL_JOB_MODE=1 node {$scriptPath} {$sourceUsername}";

            Log::info("Executing discovery command: {$discoveryCommand}");

            $discoveryOutput = shell_exec($discoveryCommand . ' 2>&1');

            $discoveredUsernames = [];
            $allDiscoveredUsernames = []; // Track all usernames discovered during the entire process

            if ($discoveryOutput) {
                Log::info("Discovery output received, extracting usernames...");

                // Extract all usernames from the output using regex
                if (preg_match_all('/username:\s*[\'"]([^\'"]+)[\'"]/', $discoveryOutput, $matches)) {
                    $discoveredUsernames = array_unique($matches[1]);
                    Log::info("DEBUG: Found " . count($discoveredUsernames) . " usernames on @{$sourceUsername} page");
                    Log::info("DEBUG: Raw discovered usernames: " . implode(', ', array_slice($discoveredUsernames, 0, 20)) . (count($discoveredUsernames) > 20 ? " and " . (count($discoveredUsernames) - 20) . " more" : ""));
                } else {
                    Log::warning("DEBUG: No usernames found in discovery output from @{$sourceUsername}");
                    Log::info("DEBUG: Discovery output sample: " . substr($discoveryOutput, 0, 500));
                }
            } else {
                Log::error("Discovery command failed - no output from @{$sourceUsername}");
            }

            // Step 2: Filter out existing usernames and take the target count
            $existingUsernames = \App\Models\Profile::pluck('username')->toArray();
            Log::info("DEBUG: Existing usernames in database: " . implode(', ', $existingUsernames));

            // Clean usernames by removing quotes and trimming
            $cleanDiscoveredUsernames = array_map(function($username) {
                return trim($username, "'\"");
            }, $discoveredUsernames);

            $newUsernames = array_filter($cleanDiscoveredUsernames, function($username) use ($existingUsernames) {
                return !in_array($username, $existingUsernames) && $username !== 'oftv' && $username !== 'onlyfans' && !empty($username);
            });

            Log::info("DEBUG: After filtering existing usernames: " . count($newUsernames) . " new usernames remain");
            if (!empty($newUsernames)) {
                Log::info("DEBUG: New usernames to scrape: " . implode(', ', array_slice(array_values($newUsernames), 0, 15)));
            }

            // Take target count of new usernames
            $profilesToScrape = array_slice(array_values($newUsernames), 0, $this->targetCount);

            // Update discoveredUsernames to use cleaned version for consistency
            $discoveredUsernames = $cleanDiscoveredUsernames;

            if (empty($profilesToScrape)) {
                Log::warning("No new usernames found to scrape from @{$sourceUsername}");
                    $notification = Notification::make()
                    ->title('Profile Discovery Completed')
                    ->body("Scanned @{$sourceUsername} but found no new usernames to discover. All usernames from this profile already exist in the database.")
                    ->warning();

                    if ($this->notificationId) {
                        $notification->id($this->notificationId);
                    }

                    $notification->send();
                return;
            }

            Log::info("Will scrape " . count($profilesToScrape) . " new profiles discovered from @{$sourceUsername}: " . implode(', ', $profilesToScrape));

            $scrapedProfiles = [];
            $successfulCount = 0;

            // Scrape each profile individually using the working scraper
            foreach ($profilesToScrape as $username) {
                try {
                    Log::info("Scraping profile: {$username}");

                    // Use the working scraper that gets real data
                    $scriptPath = base_path('app/Modules/Scraper/Assets/Javascript/playwright-public-scraper.js');
                    $command = "LARAVEL_JOB_MODE=1 node {$scriptPath} {$username}";

                    Log::info("Executing scraper command: {$command}");

                    $output = shell_exec($command . ' 2>&1');

                    if ($output) {
                        Log::info("Scraper output received, length: " . strlen($output));

                        // Extract JSON from output (handle multi-line JSON)
                        $lines = explode("\n", trim($output));

                        // Find the last complete JSON object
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

                        if (!empty($jsonString)) {
                            $profileData = json_decode($jsonString, true);

                            if ($profileData && isset($profileData['username'])) {
                                // Save the main profile data
                                try {
                                    \App\Models\Profile::updateOrCreate(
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
                                            'method'           => $profileData['method']           ?? 'discovery_browser_automation',
                                        ],
                                    );
                                    $scrapedProfiles[] = $profileData;
                                    $successfulCount++;
                                    Log::info("Successfully scraped and stored profile: {$username} - " . ($profileData['likes'] ?? 0) . " likes, " . ($profileData['followers'] ?? 0) . " followers");

                                    // Handle discovered usernames from this profile
                                    if (isset($profileData['discovered_usernames']) && is_array($profileData['discovered_usernames'])) {
                                        $discoveredCount = count($profileData['discovered_usernames']);
                                        Log::info("Profile {$username} discovered {$discoveredCount} usernames during scraping");

                                        // Add discovered usernames to our collection for potential future scraping
                                        foreach ($profileData['discovered_usernames'] as $discoveredUsername) {
                                            if (!isset($allDiscoveredUsernames[$discoveredUsername])) {
                                                $allDiscoveredUsernames[$discoveredUsername] = true;
                                                Log::info("New username discovered: {$discoveredUsername}");
                                            }
                                        }
                                    }
                                } catch (Exception $e) {
                                    Log::error("Failed to store profile data for {$username}: " . $e->getMessage());
                                }
                            } else {
                                Log::warning("Failed to parse JSON for profile: {$username}");
                            }
                        } else {
                            Log::warning("No JSON found in scraper output for profile: {$username}");
                        }
                    } else {
                        Log::warning("Scraper command failed for profile: {$username} - no output");
                    }

                } catch (Exception $e) {
                    Log::warning("Failed to scrape profile {$username}: " . $e->getMessage());
                    // Continue with next profile
                }
            }

            $count = count($scrapedProfiles);

            Log::info("Discovery process completed, successfully scraped {$count} profiles");

            if ($count > 0) {
                // Extract usernames for notification
                $usernames = array_map(function($profile) {
                    return $profile['username'] ?? 'unknown';
                }, $scrapedProfiles);

                $totalDiscoveredUsernames = count($allDiscoveredUsernames);
                Log::info("Successfully discovered and stored {$count} new profiles: " . implode(', ', $usernames));
                Log::info("Total usernames discovered during process: {$totalDiscoveredUsernames}");

                $notification = Notification::make()
                    ->title('Profile Discovery Completed')
                    ->body("Found {$count} new profiles from @{$sourceUsername}" . ($totalDiscoveredUsernames > $count ? " and discovered {$totalDiscoveredUsernames} total usernames" : "") . ": " . implode(', ', array_slice($usernames, 0, 5)) . ($count > 5 ? " and " . ($count - 5) . " more" : ""))
                    ->success();

                if ($this->notificationId) {
                    $notification->id($this->notificationId);
                }

                $notification->send();
            } else {
                Log::warning('Profile discovery returned no results');

                $notification = Notification::make()
                    ->title('Profile Discovery Completed')
                    ->body('No new profiles were discovered. This may be due to anti-bot measures or network issues.')
                    ->warning();

                if ($this->notificationId) {
                    $notification->id($this->notificationId);
                }

                $notification->send();
            }
        } catch (Exception $e) {
            Log::error('Failed to discover new profiles: ' . $e->getMessage());

            $notification = Notification::make()
                ->title('Profile Discovery Failed')
                ->body("Failed to discover new profiles: {$e->getMessage()}")
                ->danger();

            if ($this->notificationId) {
                $notification->id($this->notificationId);
            }

            $notification->send();

            throw $e;
        }
    }
}
