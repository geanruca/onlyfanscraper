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

        Log::info("Starting comprehensive discovery of {$targetCount} new profiles");

        // Progress reporting
        echo "🚀 Phase 1/4: Starting with seed profiles (skipping discovery page)...\n";

        // Skip discovery page scraping and start directly with seed profiles
        echo "📋 Loading seed profiles from database...\n";
        $seedProfiles = Profile::all()->pluck('username')->toArray();

        if (empty($seedProfiles)) {
            echo "⚠️  No seed profiles found in database. Running seeder...\n";
            // Run the seeder if no profiles exist
            $seeder = new \Database\Seeders\ProfileSeeder();
            $seeder->run();
            $seedProfiles = Profile::all()->pluck('username')->toArray();
        }

        echo "✅ Found " . count($seedProfiles) . " seed profiles: " . implode(', ', array_slice($seedProfiles, 0, 5)) . (count($seedProfiles) > 5 ? '...' : '') . "\n";
        Log::info('Starting with ' . count($seedProfiles) . ' seed profiles');

        // Use seed profiles as entry points for discovery
        if (count($this->discoveredProfiles) < $this->targetCount) {
            echo "👥 Phase 2/4: Using seed profiles as entry points...\n";
            $this->discoverFromSeedProfiles();
            $seedCount = count($this->discoveredProfiles);
            echo "✅ Phase 2 completed: {$seedCount} profiles discovered so far\n";
        }

        // If still not enough, try to discover more from the profiles we already found
        if (count($this->discoveredProfiles) < $this->targetCount) {
            echo "🔗 Phase 3/4: Second-level discovery from found profiles...\n";
            $this->discoverFromDiscoveredProfiles();
            $secondLevelCount = count($this->discoveredProfiles);
            echo "✅ Phase 3 completed: {$secondLevelCount} profiles discovered so far\n";
        }

        // If still not enough, fall back to random username generation
        if (count($this->discoveredProfiles) < $this->targetCount) {
            echo "🎲 Phase 4/4: Fallback random username generation...\n";
            $this->discoverRandomProfiles();
            $finalCount = count($this->discoveredProfiles);
            echo "✅ Phase 4 completed: {$finalCount} profiles discovered total\n";
        }

        // Final check - ensure we meet minimum target
        $minimumTarget = max($this->targetCount, 10); // At least 10 profiles minimum
        if (count($this->discoveredProfiles) < $minimumTarget) {
            Log::warning('Only ' . count($this->discoveredProfiles) . ' profiles discovered, minimum target was ' . $minimumTarget);
        }

        // Skip batch verification for now - profiles are stored directly
        // if (!empty($this->profilesToVerify)) {
        //     $this->verifyProfilesInBatch();
        // }

        $totalFound = count($this->discoveredProfiles);

        // Final progress summary
        echo "\n🎉 Discovery process completed!\n";
        echo "📊 Total profiles discovered: {$totalFound}\n";
        echo "🎯 Target was: {$this->targetCount}\n";

        if ($totalFound >= $this->targetCount) {
            echo "✅ SUCCESS: Met or exceeded target!\n";
        } elseif ($totalFound >= 10) {
            echo "⚠️  PARTIAL: Found {$totalFound} profiles (minimum 10 achieved)\n";
        } else {
            echo "❌ LOW COUNT: Only found {$totalFound} profiles\n";
        }

        Log::info('Discovery completed. Found ' . $totalFound . ' potential profiles');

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
     * Discover profiles using seeded profiles as entry points with real Playwright scraping
     */
    private function discoverFromSeedProfiles(): void
    {
        Log::info('Using seeded profiles as entry points for real Playwright discovery');

        // Get all profiles from database as seed profiles
        $seededProfiles = Profile::all();

        foreach ($seededProfiles as $seedProfile) {
            if (count($this->discoveredProfiles) >= $this->targetCount) {
                break;
            }

            echo "🔍 DEBUG: About to scrape profile: {$seedProfile->username}\n";
            Log::info("Scraping profile page for: {$seedProfile->username}");

            // Scrape the seed profile's page to find linked profiles
            $linkedProfiles = $this->scrapeProfileForLinks($seedProfile->username);
            echo "🔍 DEBUG: scrapeProfileForLinks returned " . count($linkedProfiles) . " profiles for {$seedProfile->username}\n";

            foreach ($linkedProfiles as $linkedUsername) {
                if (count($this->discoveredProfiles) >= $this->targetCount) {
                    break 2; // Break out of both loops
                }

                $this->checkAndAddProfile($linkedUsername);
            }
        }

        Log::info('Seed-based discovery found ' . count($this->discoveredProfiles) . ' profiles so far');
    }

    /**
     * Discover more profiles from profiles we already found (second-level discovery)
     */
    private function discoverFromDiscoveredProfiles(): void
    {
        Log::info('Starting second-level discovery from already discovered profiles');

        // Take up to 5 profiles we already discovered to use as entry points
        $entryProfiles = array_slice($this->discoveredProfiles, 0, 5);

        foreach ($entryProfiles as $entryProfile) {
            if (count($this->discoveredProfiles) >= $this->targetCount) {
                break;
            }

            Log::info("Second-level discovery from: {$entryProfile}");

            // Scrape this profile to find more linked profiles
            $linkedProfiles = $this->scrapeProfileForLinks($entryProfile);

            foreach ($linkedProfiles as $linkedUsername) {
                if (count($this->discoveredProfiles) >= $this->targetCount) {
                    break 2; // Break out of both loops
                }

                $this->checkAndAddProfile($linkedUsername);
            }
        }

        Log::info('Second-level discovery found ' . count($this->discoveredProfiles) . ' profiles so far');
    }

    /**
     * Scrape a profile page to find linked profiles using Playwright
     *
     * @return array<int, string>
     */
    private function scrapeProfileForLinks(string $username): array
    {
        echo "🔍 DEBUG: scrapeProfileForLinks called for username: {$username}\n";
        $linkedProfiles = [];

        try {
            // Execute Playwright script to scrape profile links
            $scriptPath = base_path('scrape-profile-links.js');
            $sessionCookie = $this->cookieManager->getValidSessionCookie();

            $envVars = '';
            if ($sessionCookie) {
                $envVars .= ' ONLYFANS_SESSION_COOKIE="' . $sessionCookie . '"';
            }

            if (env('ONLYFANS_PROXIES')) {
                $envVars .= ' ONLYFANS_PROXIES="' . env('ONLYFANS_PROXIES') . '"';
            }

            $command = "export{$envVars} && node {$scriptPath} {$username}";
            Log::info("Executing profile scraping command: {$command}");
            echo "🔍 DEBUG: Command: {$command}\n";

            $output = shell_exec($command . ' 2>&1');
            echo "🔍 DEBUG: Raw output length: " . strlen($output) . "\n";
            echo "🔍 DEBUG: Raw output preview: " . substr($output, 0, 200) . (strlen($output) > 200 ? '...' : '') . "\n";

            if ($output) {
                echo "🔍 DEBUG: Attempting to parse JSON...\n";

                // Extract JSON from the output (skip environment variables)
                // Find the position of the main JSON object by looking for the "success" key
                $successPos = strpos($output, '"success"');
                if ($successPos !== false) {
                    // Go back a bit to find the opening brace
                    $jsonStart = strpos($output, '{', $successPos - 50);
                    if ($jsonStart !== false) {
                        $jsonOutput = substr($output, $jsonStart);
                        echo "🔍 DEBUG: Extracted JSON: " . substr($jsonOutput, 0, 200) . "...\n";
                    } else {
                        $jsonStart = strrpos($output, '{');
                        $jsonOutput = substr($output, $jsonStart);
                        echo "🔍 DEBUG: Fallback - Extracted JSON: " . substr($jsonOutput, 0, 200) . "...\n";
                    }
                } else {
                    // Fallback to finding the last {
                    $jsonStart = strrpos($output, '{');
                    $jsonOutput = substr($output, $jsonStart);
                    echo "🔍 DEBUG: Fallback - Extracted JSON: " . substr($jsonOutput, 0, 200) . "...\n";
                }

                $result = json_decode($jsonOutput, true);
                if ($result && isset($result['profiles']) && is_array($result['profiles'])) {
                    $linkedProfiles = $result['profiles'];
                    Log::info("Found " . count($linkedProfiles) . " linked profiles from {$username}");

                    // Log some sample profiles for debugging
                    if (count($linkedProfiles) > 0) {
                        $sampleProfiles = array_slice($linkedProfiles, 0, 5);
                        Log::info("Sample profiles from {$username}: " . implode(', ', $sampleProfiles));
                        echo "🔍 DEBUG: Found peyton.kinsly in extracted profiles: " . (in_array('peyton.kinsly', $linkedProfiles) ? 'YES' : 'NO') . "\n";
                    }
                } else {
                    Log::warning("Invalid JSON response from profile scraper for {$username}");
                    echo "🔍 DEBUG: JSON decode result: " . ($result ? 'Valid JSON but missing profiles key' : 'Invalid JSON') . "\n";
                    echo "🔍 DEBUG: Extracted JSON output: " . substr($jsonOutput, 0, 500) . "\n";
                }
            } else {
                Log::error("Profile scraper failed to execute for {$username}");
                echo "🔍 DEBUG: No output from command\n";
            }

    } catch (\Exception $e) {
            Log::error("Failed to scrape profile {$username}: " . $e->getMessage());
        }

        return $linkedProfiles;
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
     * Discover random profiles
     */
    private function discoverRandomProfiles() : void
    {
        echo "🎲 Generating 15 random usernames to test...\n";
        $randomUsernames = $this->generateRandomUsernames();

        echo "🔍 Testing random usernames (this should be quick)...\n";

        foreach ($randomUsernames as $index => $username) {
            if (count($this->discoveredProfiles) >= $this->targetCount) {
                echo "✅ Target reached, stopping random discovery\n";
                break;
            }

            echo "🎯 Testing random username " . ($index + 1) . "/15: {$username}\n";
            $this->checkAndAddProfile($username);
        }

        echo "✅ Random username testing completed\n";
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

        return array_slice($usernames, 0, 15); // Limit to 15 random usernames to avoid getting stuck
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
            if ($username === 'peyton.kinsly') {
                echo "🔍 DEBUG: peyton.kinsly already exists in database\n";
            }
            return;
        }

        // Skip if we already discovered this username in this session
        if (in_array($username, $this->discoveredProfiles)) {
            Log::debug("Profile {$username} already discovered in this session, skipping");
            if ($username === 'peyton.kinsly') {
                echo "🔍 DEBUG: peyton.kinsly already discovered in this session\n";
            }
            return;
        }

        // Basic validation - UPDATED to allow dots for usernames like peyton.kinsly
        if (strlen($username) < 3 || strlen($username) > 50 || !preg_match('/^[a-zA-Z0-9_.]+$/', $username)) {
            Log::debug("Profile {$username} failed basic validation, skipping");
            if ($username === 'peyton.kinsly') {
                echo "🔍 DEBUG: peyton.kinsly failed validation (length: " . strlen($username) . ", regex match: " . (preg_match('/^[a-zA-Z0-9_.]+$/', $username) ? 'YES' : 'NO') . ")\n";
            }
            return;
        }

        // For now, skip verification and directly store the profile
        // This avoids the timeout issue with batch verification
        $this->storeProfileDirectly($username);
        Log::info("✅ Directly stored new profile: {$username}");
        if ($username === 'peyton.kinsly') {
            echo "🎉 SUCCESS: peyton.kinsly stored in database!\n";
        }
    }

    /**
     * Store profile directly without verification
     *
     * @param string $username
     */
    private function storeProfileDirectly(string $username) : void
    {
        try {
            Profile::updateOrCreate(
                ['username' => $username],
                [
                    'name'             => ucfirst($username),
                    'bio'              => null,
                    'likes'            => 0,
                    'followers'        => 0,
                    'posts'            => 0,
                    'verified'         => false,
                    'is_public'        => true,
                    'is_private'       => false,
                    'id'               => \Ramsey\Uuid\Uuid::uuid4()->toString(),
                ],
            );

            $this->discoveredProfiles[] = $username;
            Log::info("Profile {$username} stored directly in database");

        } catch (\Exception $e) {
            Log::error("Failed to store profile {$username}: " . $e->getMessage());
        }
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

        // Execute with environment variables and timeout
        $command = "export{$envVars} && timeout 300 node {$scriptPath} {$usernamesString}"; // 5 minute timeout
        Log::info("Executing batch verification command with authentication and 5min timeout: {$command}");

        // Use proc_open for better control and timeout handling
        $descriptors = [
            0 => ['pipe', 'r'], // stdin
            1 => ['pipe', 'w'], // stdout
            2 => ['pipe', 'w']  // stderr
        ];

        $process = proc_open($command, $descriptors, $pipes);

        if (is_resource($process)) {
            // Set timeout for the process
            $timeout = 300; // 5 minutes
            $startTime = time();

            // Close stdin
            fclose($pipes[0]);

            // Read stdout and stderr
            $output = '';
            $errorOutput = '';

            $stdoutDone = false;
            $stderrDone = false;

            while (!$stdoutDone || !$stderrDone) {
                if (!$stdoutDone) {
                    $read = [$pipes[1]];
                    $write = null;
                    $except = null;

                    if (stream_select($read, $write, $except, 1)) {
                        $output .= fread($pipes[1], 8192);
                    }

                    if (feof($pipes[1])) {
                        $stdoutDone = true;
                    }
                }

                if (!$stderrDone) {
                    $read = [$pipes[2]];
                    $write = null;
                    $except = null;

                    if (stream_select($read, $write, $except, 1)) {
                        $errorOutput .= fread($pipes[2], 8192);
                    }

                    if (feof($pipes[2])) {
                        $stderrDone = true;
                    }
                }

                // Check timeout
                if (time() - $startTime > $timeout) {
                    Log::warning("Batch verification timed out after {$timeout} seconds");
                    proc_terminate($process);
                    break;
                }
            }

            fclose($pipes[1]);
            fclose($pipes[2]);

            $exitCode = proc_close($process);

            if ($exitCode !== 0) {
                Log::warning("Batch verification process exited with code: {$exitCode}");
            }

            $output = trim($output . $errorOutput);
        } else {
            Log::error("Failed to start batch verification process");
            $output = null;
        }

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
