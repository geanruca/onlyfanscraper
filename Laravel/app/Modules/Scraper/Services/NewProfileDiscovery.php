<?php

declare(strict_types=1);

namespace App\Modules\Scraper\Services;

use App\Models\Profile;
use Exception;
use Illuminate\Support\Facades\Log;

use function array_slice;
use function count;
use function in_array;
use function is_array;
use function strlen;

/**
 * Service for discovering new OnlyFans profiles using various scraping strategies
 *
 * This service orchestrates the discovery of new profiles by:
 * 1. Using seed profiles as entry points for scraping
 * 2. Performing second-level discovery from found profiles
 * 3. Applying validation and filtering
 * 4. Storing discovered profiles in the database
 */
class NewProfileDiscovery
{
    private OnlyFansScraper $scraper;
    private CookieManager $cookieManager;

    /**
     * @var array<int, string> List of profiles discovered in current session
     */
    private array $discoveredProfiles = [];

    /**
     * @var array<int, string> Profiles pending verification (currently unused)
     */
    private array $profilesToVerify = [];

    /**
     * @var int Target number of profiles to discover
     */
    private int $targetCount = 10;

    /**
     * @var array<int, string> Usernames to monitor with enhanced debug output
     */
    private array $debugUsernames = ['peyton.kinsly'];

    public function __construct(OnlyFansScraper $scraper, CookieManager $cookieManager)
    {
        $this->scraper = $scraper;
        $this->cookieManager = $cookieManager;
    }

    /**
     * Check if username should have enhanced debug output
     */
    private function shouldDebugUsername(string $username): bool
    {
        return in_array($username, $this->debugUsernames, true);
    }

    /**
     * Log enhanced debug information for specific usernames
     */
    private function logDebugUsername(string $username, string $message): void
    {
        if ($this->shouldDebugUsername($username)) {
            Log::debug("DEBUG {$username}: {$message}");
            echo "🔍 DEBUG: {$message}\n";
        }
    }

    /**
     * Validate username format and length
     */
    private function isValidUsername(string $username): bool
    {
        return strlen($username) >= 3
            && strlen($username) <= 50
            && preg_match('/^[a-zA-Z0-9_.]+$/', $username);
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
            echo "⚠️  No seed profiles found in database.\n";
            echo "💡 Please add some seed profiles manually to the database first.\n";
            return [];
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

        // No fallback to fake username generation - only use real discovered profiles
        $finalCount = count($this->discoveredProfiles);
        if ($finalCount < $this->targetCount) {
            echo "⚠️  Only {$finalCount} profiles discovered, target was {$this->targetCount}\n";
            echo "💡 Consider adding more seed profiles to the database for better discovery\n";
        } else {
            echo "✅ Discovery target reached: {$finalCount} profiles discovered\n";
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
                        // Debug: Check if peyton.kinsly was found (can be removed in production)
                        if (in_array('peyton.kinsly', $linkedProfiles)) {
                            Log::info("Found peyton.kinsly in extracted profiles");
                        }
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
     * Check if profile exists and add if it's new
     *
     * This method validates and stores new profiles, ensuring:
     * - Target count limit is not exceeded
     * - Profile doesn't already exist in database
     * - Profile hasn't been discovered in current session
     * - Username meets validation requirements
     */
    private function checkAndAddProfile(string $username): void
    {
        if ($this->shouldSkipDiscovery($username)) {
            return;
        }

        if (!$this->isValidUsername($username)) {
            $this->logDebugUsername($username, "Failed validation (length: " . strlen($username) . ")");
            Log::debug("Profile {$username} failed basic validation, skipping");
            return;
        }

        $this->storeProfileDirectly($username);
        Log::info("✅ Directly stored new profile: {$username}");

        if ($this->shouldDebugUsername($username)) {
            echo "🎉 SUCCESS: {$username} stored in database!\n";
        }
    }

    /**
     * Determine if profile discovery should be skipped
     */
    private function shouldSkipDiscovery(string $username): bool
    {
        // Skip if we already have enough profiles
        if (count($this->discoveredProfiles) >= $this->targetCount) {
            Log::info("Target count reached ({$this->targetCount}), stopping discovery");
            return true;
        }

        // Skip if profile already exists in database
        if (Profile::where('username', $username)->exists()) {
            Log::debug("Profile {$username} already exists in database, skipping");
            return true;
        }

        // Skip if we already discovered this username in this session
        if (in_array($username, $this->discoveredProfiles)) {
            Log::debug("Profile {$username} already discovered in this session, skipping");
            return true;
        }

        return false;
    }

    /**
     * Scrape detailed profile data for an array of usernames
     *
     * @param array<int, string> $usernames
     * @return array<int, array<string, mixed>>
     */
    public function scrapeProfilesData(array $usernames) : array
    {
        if (empty($usernames)) {
            Log::info('No usernames provided for profile data scraping');
            return [];
        }

        Log::info("Starting detailed profile data scraping for " . count($usernames) . " profiles");

        // Use the batch scraper to get detailed profile data
        $scriptPath = base_path('playwright-batch-scraper.js');
        $usernamesString = implode(' ', array_map('escapeshellarg', $usernames));

        // Get session cookie
        $sessionCookie = $this->cookieManager->getValidSessionCookie();
        $envVars = '';

        if ($sessionCookie) {
            $envVars .= ' ONLYFANS_SESSION_COOKIE="' . $sessionCookie . '"';
        }

        if (env('ONLYFANS_PROXIES')) {
            $envVars .= ' ONLYFANS_PROXIES="' . env('ONLYFANS_PROXIES') . '"';
        }

        $command = "export{$envVars} && node {$scriptPath} {$usernamesString}";
        Log::info("Executing detailed profile scraping command: {$command}");

        $output = shell_exec($command . ' 2>&1');
        echo "🔍 DEBUG: Command output length: " . strlen($output) . "\n";
        echo "🔍 DEBUG: First 500 chars: " . substr($output, 0, 500) . "\n";
        echo "🔍 DEBUG: Last 500 chars: " . substr($output, -500) . "\n";

        if ($output) {
            // Extract JSON from the output (skip environment variables)
            // Look for the last opening brace - that's where our JSON starts
            $jsonStart = strrpos($output, '{');

            echo "🔍 DEBUG: JSON start position: " . ($jsonStart !== false ? $jsonStart : 'not found') . "\n";

            if ($jsonStart !== false) {
                $jsonOutput = substr($output, $jsonStart);
                echo "🔍 DEBUG: Extracted JSON length: " . strlen($jsonOutput) . "\n";
                echo "🔍 DEBUG: JSON preview: " . substr($jsonOutput, 0, 200) . "\n";

                $results = json_decode($jsonOutput, true);
                echo "🔍 DEBUG: JSON decode result: " . ($results !== null ? 'success' : 'failed') . "\n";

                if ($results === null) {
                    echo "🔍 DEBUG: JSON error: " . json_last_error_msg() . "\n";
                }

                if ($results) {
                    Log::info('Successfully scraped detailed data for profiles');

                    // Update profiles in database with detailed data
                    $updatedProfiles = [];
                    foreach ($usernames as $username) {
                        if (isset($results[$username])) {
                            $profileData = $results[$username];
                            $this->updateProfileWithDetailedData($username, $profileData);
                            $updatedProfiles[] = $profileData;
                            Log::info("Updated profile data for: {$username}");
                        } else {
                            Log::warning("No data found for profile: {$username}");
                        }
                    }

                    return $updatedProfiles;
                } else {
                    Log::warning("No JSON found in profile scraper output");
                    echo "🔍 DEBUG: No JSON found in output\n";
                    echo "🔍 DEBUG: Full output preview: " . substr($output, -500) . "\n";
                }
            } else {
                Log::error("Profile scraper failed to execute");
                echo "🔍 DEBUG: No output from command\n";
                return [];
            }
        } else {
            Log::error("No output received from profile scraper");
            return [];
        }
    }

    /**
     * Update profile with detailed scraped data
     *
     * @param string $username
     * @param array<string, mixed> $profileData
     */
    private function updateProfileWithDetailedData(string $username, array $profileData) : void
    {
        try {
            Profile::updateOrCreate(
                ['username' => $username],
                [
                    'name'             => isset($profileData['name']) ? $profileData['name'] : null,
                    'bio'              => isset($profileData['bio']) ? $profileData['bio'] : null,
                    'likes'            => isset($profileData['likes']) ? $profileData['likes'] : 0,
                    'followers'        => isset($profileData['followers']) ? $profileData['followers'] : 0,
                    'posts'            => isset($profileData['posts']) ? $profileData['posts'] : 0,
                    'verified'         => isset($profileData['verified']) ? $profileData['verified'] : false,
                    'is_public'        => isset($profileData['is_public']) ? $profileData['is_public'] : true,
                    'is_private'       => isset($profileData['is_private']) ? $profileData['is_private'] : false,
                    'page_title'       => isset($profileData['page_title']) ? $profileData['page_title'] : null,
                    'meta_description' => isset($profileData['meta_description']) ? $profileData['meta_description'] : null,
                    'scraped_at'       => now(),
                    'method'           => 'detailed_profile_scraping'
                ]
            );

            Log::info("Updated profile data for {$username}: " .
                      "name='" . (isset($profileData['name']) ? $profileData['name'] : 'N/A') . "', " .
                      "followers=" . (isset($profileData['followers']) ? $profileData['followers'] : 0) . ", " .
                      "likes=" . (isset($profileData['likes']) ? $profileData['likes'] : 0));

        } catch (\Exception $e) {
            Log::error("Failed to update profile data for {$username}: " . $e->getMessage());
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
