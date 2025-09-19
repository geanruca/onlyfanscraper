<?php

namespace App\Modules\Scraper\Services;

use App\Models\Profile;

use function array_slice;
use function count;

use Exception;
use Illuminate\Support\Facades\Log;

use function in_array;
use function is_array;
use function strlen;

class NewProfileDiscovery
{
    private OnlyFansScraper $scraper;
    private CookieManager $cookieManager;

    /**
     * @var array<int, string>
     */
    private array $discoveredProfiles = [];

    /**
     * @var array<int, string>
     */
    private array $profilesToVerify = [];
    private int $targetCount        = 10;

    public function __construct(OnlyFansScraper $scraper, CookieManager $cookieManager)
    {
        $this->scraper = $scraper;
        $this->cookieManager = $cookieManager;
    }

    /**
     * Discover exactly the target number of new profiles by scraping OnlyFans discovery page
     *
     * @return array<int, string>
     */
    public function discoverNewProfiles(int $targetCount = 10) : array
    {
        $this->targetCount        = $targetCount;
        $this->discoveredProfiles = [];

        Log::info("Starting discovery of {$targetCount} new profiles from OnlyFans discovery page");

        try {
            // Use Playwright to scrape the OnlyFans discovery page
            $this->scrapeOnlyFansDiscoveryPage();
        } catch (Exception $e) {
            Log::error('Failed to scrape OnlyFans discovery page: ' . $e->getMessage());
            // No fallback - only real scraping is allowed
        }

        // If we still don't have enough profiles, log the issue
        if (count($this->discoveredProfiles) < $this->targetCount) {
            Log::warning('Not enough profiles discovered from OnlyFans scraping. Only ' . count($this->discoveredProfiles) . ' out of ' . $this->targetCount . ' found.');
        }

        // Verify profiles in batches using optimized scraper (only if we found profiles)
        if (!empty($this->profilesToVerify)) {
            $this->verifyProfilesInBatch();
        }

        Log::info('Discovery completed. Found ' . count($this->discoveredProfiles) . ' new profiles');

        return $this->discoveredProfiles;
    }

    /**
     * Scrape OnlyFans discovery page to find new profiles
     */
    private function scrapeOnlyFansDiscoveryPage() : void
    {
        Log::info('Scraping OnlyFans discovery page: https://onlyfans.com/onlyfans');

        // Execute the external Playwright script with authentication environment variables
        $scriptPath = base_path('scrape-discovery-fixed.js');

        // Get session cookie automatically using CookieManager
        $sessionCookie = $this->cookieManager->getValidSessionCookie();
        $envVars = '';

        // Debug: Log cookie status
        Log::info("Cookie Manager Status:");
        Log::info("Session cookie available: " . ($sessionCookie ? 'YES' : 'NO'));
        Log::info("ONLYFANS_PROXIES: " . (env('ONLYFANS_PROXIES') ? 'SET' : 'NOT SET'));

        if ($sessionCookie) {
            $envVars .= ' ONLYFANS_SESSION_COOKIE="' . $sessionCookie . '"';
            Log::info("Using session cookie: " . substr($sessionCookie, 0, 10) . "...");
        }

        // Add proxy support
        if (env('ONLYFANS_PROXIES')) {
            $envVars .= ' ONLYFANS_PROXIES="' . env('ONLYFANS_PROXIES') . '"';
        }

        // Execute with environment variables
        $command = "export{$envVars} && node {$scriptPath}";
        Log::info("Executing discovery command with authentication: {$command}");
        $output = shell_exec($command . ' 2>&1');

        if ($output) {
            // Find the JSON output in the output (it might have console.log messages)
            $lines      = explode("\n", $output);
            $jsonOutput = null;

            foreach ($lines as $line) {
                if (strpos($line, '{"success":') === 0 || strpos($line, '{"success":') !== false) {
                    $jsonOutput = $line;
                    break;
                }
            }

            if ($jsonOutput) {
                $result = json_decode($jsonOutput, true);
                if ($result && isset($result['profiles'])) {
                    Log::info('Found ' . count($result['profiles']) . ' profiles from discovery page');

                    foreach ($result['profiles'] as $profileData) {
                        if (count($this->discoveredProfiles) >= $this->targetCount) {
                            break;
                        }

                        $this->checkAndAddProfile($profileData['username']);
                    }
                } else {
                    Log::error('Failed to parse discovery page results: ' . $jsonOutput);
                }
            } else {
                Log::error('No JSON output found in discovery script: ' . $output);
            }
        } else {
            Log::error('Discovery script failed to execute');
        }
    }


    /**
     * Discover profiles from a seed profile
     *
     * @phpstan-ignore method.unused
     */
    private function discoverFromProfile(string $username): void
    {
        try {
            Log::info("Discovering profiles from seed: {$username}");

            // Try to scrape the profile to get basic info
            $profileData = $this->scraper->scrapeProfile($username);

            if ($profileData) {
                // Generate potential usernames based on common patterns
                $potentialUsernames = $this->generatePotentialUsernames($username);

                foreach ($potentialUsernames as $potentialUsername) {
                    if (count($this->discoveredProfiles) >= $this->targetCount) {
                        break;
                    }

                    $this->checkAndAddProfile($potentialUsername);
                }
            }
        } catch (Exception $e) {
            Log::warning("Failed to discover from profile {$username}: " . $e->getMessage());
        }
    }

    /**
     * Generate potential usernames based on patterns
     *
     * @return array<int, string>
     */
    private function generatePotentialUsernames(string $baseUsername) : array
    {
        $variations = [];

        // Add numbers
        for ($i = 1; $i <= 99; $i++) {
            $variations[] = $baseUsername . $i;
            $variations[] = $baseUsername . '_' . $i;
        }

        // Add common suffixes
        $suffixes = ['girl', 'baby', 'queen', 'princess', 'angel', 'doll', 'honey', 'sweet', 'hot', 'sexy'];
        foreach ($suffixes as $suffix) {
            $variations[] = $baseUsername . $suffix;
            $variations[] = $baseUsername . '_' . $suffix;
        }

        // Add common prefixes
        $prefixes = ['miss', 'little', 'big', 'real', 'official'];
        foreach ($prefixes as $prefix) {
            $variations[] = $prefix . $baseUsername;
            $variations[] = $prefix . '_' . $baseUsername;
        }

        return array_slice($variations, 0, 50); // Limit to 50 variations per base
    }

    /**
     * Discover random profiles
     */
    private function discoverRandomProfiles() : void
    {
        $randomUsernames = $this->generateRandomUsernames();

        foreach ($randomUsernames as $username) {
            if (count($this->discoveredProfiles) >= $this->targetCount) {
                break;
            }

            $this->checkAndAddProfile($username);
        }
    }

    /**
     * Generate random usernames
     *
     * @return array<int, string>
     */
    private function generateRandomUsernames() : array
    {
        $adjectives = ['hot', 'sexy', 'cute', 'beautiful', 'gorgeous', 'stunning', 'amazing', 'incredible'];
        $nouns      = ['girl', 'baby', 'queen', 'princess', 'angel', 'doll', 'honey', 'sweet', 'babe', 'lady'];
        $numbers    = range(1, 999);

        $usernames = [];

        // Generate combinations
        foreach ($adjectives as $adj) {
            foreach ($nouns as $noun) {
                $usernames[] = $adj . $noun;
                $usernames[] = $adj . '_' . $noun;

                // Add numbers
                foreach (array_rand($numbers, 10) as $index) {
                    $usernames[] = $adj . $noun . $numbers[$index];
                    $usernames[] = $adj . '_' . $noun . '_' . $numbers[$index];
                }
            }
        }

        return array_slice($usernames, 0, 100); // Limit to 100 random usernames
    }

    /**
     * Check if profile exists and add if it's new
     */
    private function checkAndAddProfile(string $username) : void
    {
        // Skip if we already have enough profiles
        if (count($this->discoveredProfiles) >= $this->targetCount) {
            Log::info("Target count reached ({$this->targetCount}), stopping discovery");

            return;
        }

        // Skip if profile already exists in database
        if (Profile::where('username', $username)->exists()) {
            Log::debug("Profile {$username} already exists in database, skipping");

            return;
        }

        // Skip if we already discovered this username in this session
        if (in_array($username, $this->discoveredProfiles)) {
            Log::debug("Profile {$username} already discovered in this session, skipping");

            return;
        }

        // Basic validation
        if (strlen($username) < 3 || strlen($username) > 50 || !preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            Log::debug("Profile {$username} failed basic validation, skipping");

            return;
        }

        // Add to verification queue instead of scraping immediately
        $this->profilesToVerify[] = $username;
        Log::debug("Added profile {$username} to verification queue");
    }

    /**
     * Store complete profile data in database
     *
     * @param array<string, mixed> $profileData
     */
    private function storeProfileData(array $profileData) : void
    {
        try {
            Profile::updateOrCreate(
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
                    'method'           => 'new_profile_discovery',
                ],
            );

            Log::info("Stored complete profile data for: {$profileData['username']}");
        } catch (Exception $e) {
            Log::error("Failed to store profile data for {$profileData['username']}: " . $e->getMessage());
        }
    }

    /**
     * Verify profiles in batches using the optimized batch scraper
     */
    private function verifyProfilesInBatch() : void
    {
        if (empty($this->profilesToVerify)) {
            return;
        }

        Log::info('Starting batch verification of ' . count($this->profilesToVerify) . ' profiles');

        // Use the optimized batch scraper with authentication
        $scriptPath      = base_path('playwright-batch-scraper.js');
        $usernamesString = implode(' ', array_map('escapeshellarg', $this->profilesToVerify));

        // Get session cookie automatically using CookieManager
        $sessionCookie = $this->cookieManager->getValidSessionCookie();
        $envVars = '';

        if ($sessionCookie) {
            $envVars .= ' ONLYFANS_SESSION_COOKIE="' . $sessionCookie . '"';
        }

        // Add proxy support
        if (env('ONLYFANS_PROXIES')) {
            $envVars .= ' ONLYFANS_PROXIES="' . env('ONLYFANS_PROXIES') . '"';
        }

        // Execute with environment variables
        $command = "export{$envVars} && node {$scriptPath} {$usernamesString}";
        Log::info("Executing batch verification command with authentication: {$command}");
        $output = shell_exec($command . ' 2>&1');

        if ($output) {
            $results = json_decode($output, true);

            if ($results && is_array($results)) {
                Log::info('Batch verification completed. Processing results...');

                foreach ($this->profilesToVerify as $username) {
                    if (count($this->discoveredProfiles) >= $this->targetCount) {
                        Log::info('Target count reached during verification, stopping');
                        break;
                    }

                    if (isset($results[$username]) && !empty($results[$username]['username'])) {
                        $profileData = $results[$username];

                        // Store the complete profile data
                        $this->storeProfileData($profileData);
                        $this->discoveredProfiles[] = $username;
                        Log::info("✅ Verified and stored new profile: {$username} (" . count($this->discoveredProfiles) . "/{$this->targetCount})");
                    } else {
                        $errorMsg = isset($results[$username]['error']) ? $results[$username]['error'] : 'Verification failed';
                        Log::debug("Profile {$username} verification failed: {$errorMsg}");
                    }
                }
            } else {
                Log::error('Batch verification failed - invalid JSON response: ' . substr($output, 0, 500));
            }
        } else {
            Log::error('Batch verification script failed to execute');
        }
    }



    /**
     * Store discovered profiles in database (legacy method - profiles are now stored immediately)
     *
     * @phpstan-ignore method.unused
     */
    private function storeDiscoveredProfiles(): void
    {
        // Profiles are now stored immediately when discovered, so this method is mostly for logging
        Log::info('Profile discovery completed. All profiles have been stored in database.');
    }
}
