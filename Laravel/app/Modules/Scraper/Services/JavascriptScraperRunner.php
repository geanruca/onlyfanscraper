<?php

namespace App\Modules\Scraper\Services;

use Exception;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

/**
 * Service for running JavaScript scrapers via Node.js
 * Provides a unified interface for executing browser-based scraping operations
 */
class JavascriptScraperRunner
{
    private string $nodeBinary;
    private string $scraperDirectory;
    private int $timeoutSeconds;

    public function __construct()
    {
        $this->nodeBinary = $this->findNodeBinary();
        $this->scraperDirectory = $this->getScraperDirectory();
        $this->timeoutSeconds = config('scraper.javascript_timeout', 300); // 5 minutes default
    }

    /**
     * Scrape a single profile using JavaScript scraper
     *
     * @param string $username
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function scrapeProfile(string $username, array $options = []): array
    {
        try {
            Log::info("Starting JavaScript profile scrape for: {$username}");

            $scriptPath = $this->scraperDirectory . '/scrapers/profile-scraper.js';
            $command = [$this->nodeBinary, $scriptPath, 'scrape-profile', $username];

            // Add options as environment variables
            $env = $this->prepareEnvironment($options);

            $result = $this->executeCommand($command, $env);

            if ($result['success']) {
                $profileData = json_decode($result['output'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    Log::info("JavaScript profile scrape successful for: {$username}");
                    return $profileData;
                } else {
                    Log::error("Invalid JSON response from JavaScript scraper");
                    return $this->createErrorResult($username, 'Invalid JSON response');
                }
            } else {
                Log::error("JavaScript profile scrape failed for: {$username}", [
                    'error' => $result['error']
                ]);
                return $this->createErrorResult($username, $result['error']);
            }

        } catch (Exception $e) {
            Log::error("Exception during JavaScript profile scrape for {$username}: " . $e->getMessage());
            return $this->createErrorResult($username, $e->getMessage());
        }
    }

    /**
     * Discover profiles using JavaScript scraper
     *
     * @param int $count
     * @param array<string, mixed> $options
     * @return array<int, string>
     */
    public function discoverProfiles(int $count = 10, array $options = []): array
    {
        try {
            Log::info("Starting JavaScript profile discovery for {$count} profiles");

            $scriptPath = $this->scraperDirectory . '/scrapers/discovery-scraper.js';
            $command = [$this->nodeBinary, $scriptPath, 'discover-profiles', (string)$count];

            $env = $this->prepareEnvironment($options);
            $result = $this->executeCommand($command, $env);

            if ($result['success']) {
                $usernames = json_decode($result['output'], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($usernames)) {
                    Log::info("JavaScript profile discovery successful, found " . count($usernames) . " profiles");
                    return $usernames;
                } else {
                    Log::error("Invalid JSON response from discovery scraper");
                    return [];
                }
            } else {
                Log::error("JavaScript profile discovery failed", [
                    'error' => $result['error']
                ]);
                return [];
            }

        } catch (Exception $e) {
            Log::error("Exception during JavaScript profile discovery: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Batch scrape profiles using JavaScript scraper
     *
     * @param int $count
     * @param array<string, mixed> $options
     * @return array<int, array<string, mixed>>
     */
    public function batchScrapeProfiles(int $count = 10, array $options = []): array
    {
        try {
            Log::info("Starting JavaScript batch scrape for {$count} profiles");

            $scriptPath = $this->scraperDirectory . '/scrapers/batch-scraper.js';
            $command = [$this->nodeBinary, $scriptPath, 'batch-scrape', (string)$count];

            $env = $this->prepareEnvironment($options);
            $result = $this->executeCommand($command, $env, $this->timeoutSeconds * 2); // Longer timeout for batch

            if ($result['success']) {
                $profiles = json_decode($result['output'], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($profiles)) {
                    Log::info("JavaScript batch scrape successful, scraped " . count($profiles) . " profiles");
                    return $profiles;
                } else {
                    Log::error("Invalid JSON response from batch scraper");
                    return [];
                }
            } else {
                Log::error("JavaScript batch scrape failed", [
                    'error' => $result['error']
                ]);
                return [];
            }

        } catch (Exception $e) {
            Log::error("Exception during JavaScript batch scrape: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Scrape specific usernames using JavaScript scraper
     *
     * @param array<int, string> $usernames
     * @param array<string, mixed> $options
     * @return array<int, array<string, mixed>>
     */
    public function scrapeSpecificProfiles(array $usernames, array $options = []): array
    {
        try {
            Log::info("Starting JavaScript specific scrape for " . count($usernames) . " profiles");

            $scriptPath = $this->scraperDirectory . '/scrapers/batch-scraper.js';
            $command = [$this->nodeBinary, $scriptPath, 'scrape-specific', json_encode($usernames)];

            $env = $this->prepareEnvironment($options);
            $result = $this->executeCommand($command, $env, $this->timeoutSeconds * 2);

            if ($result['success']) {
                $profiles = json_decode($result['output'], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($profiles)) {
                    Log::info("JavaScript specific scrape successful, scraped " . count($profiles) . " profiles");
                    return $profiles;
                } else {
                    Log::error("Invalid JSON response from specific scraper");
                    return [];
                }
            } else {
                Log::error("JavaScript specific scrape failed", [
                    'error' => $result['error']
                ]);
                return [];
            }

        } catch (Exception $e) {
            Log::error("Exception during JavaScript specific scrape: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Check if Node.js is available
     *
     * @return bool
     */
    public function isNodeAvailable(): bool
    {
        try {
            $this->executeCommand([$this->nodeBinary, '--version']);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get Node.js version
     *
     * @return string|null
     */
    public function getNodeVersion(): ?string
    {
        try {
            $result = $this->executeCommand([$this->nodeBinary, '--version']);
            return trim($result['output']);
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Find Node.js binary
     *
     * @return string
     */
    private function findNodeBinary(): string
    {
        $possiblePaths = [
            '/usr/bin/node',
            '/usr/local/bin/node',
            '/usr/local/bin/nodejs',
            'node',
            'nodejs'
        ];

        foreach ($possiblePaths as $path) {
            if ($this->isExecutable($path)) {
                return $path;
            }
        }

        throw new Exception('Node.js binary not found. Please install Node.js.');
    }

    /**
     * Get scraper directory path
     *
     * @return string
     */
    private function getScraperDirectory(): string
    {
        $basePath = base_path('app/Modules/Scraper/Assets/Javascript');

        if (!is_dir($basePath)) {
            throw new Exception("Scraper directory not found: {$basePath}");
        }

        return $basePath;
    }

    /**
     * Execute command and return result
     *
     * @param array<int, string> $command
     * @param array<string, string> $env
     * @param int $timeout
     * @return array<string, mixed>
     */
    private function executeCommand(array $command, array $env = [], int $timeout = 300): array
    {
        $process = new Process($command, null, $env);
        $process->setTimeout($timeout);

        try {
            $process->run();

            return [
                'success' => $process->isSuccessful(),
                'output' => $process->getOutput(),
                'error' => $process->getErrorOutput()
            ];
        } catch (ProcessFailedException $e) {
            return [
                'success' => false,
                'output' => $process->getOutput(),
                'error' => $process->getErrorOutput()
            ];
        }
    }

    /**
     * Prepare environment variables for the scraper
     *
     * @param array<string, mixed> $options
     * @return array<string, string>
     */
    private function prepareEnvironment(array $options = []): array
    {
        $env = [
            'ONLYFANS_BASE_URL' => config('services.onlyfans.base_url', 'https://onlyfans.com'),
            'NODE_ENV' => 'production',
            'HEADLESS' => $options['headless'] ?? 'true',
            'TIMEOUT' => (string)($options['timeout'] ?? $this->timeoutSeconds),
        ];

        // Add proxy settings if available
        if (config('services.onlyfans.proxy')) {
            $env['PROXY_URL'] = config('services.onlyfans.proxy');
        }

        // Add custom environment variables from options
        foreach ($options as $key => $value) {
            if (is_scalar($value)) {
                $env[strtoupper($key)] = (string)$value;
            }
        }

        return $env;
    }

    /**
     * Check if a path is executable
     *
     * @param string $path
     * @return bool
     */
    private function isExecutable(string $path): bool
    {
        $process = new Process([$path, '--version']);
        $process->setTimeout(5);

        try {
            $process->run();
            return $process->isSuccessful();
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Create error result for failed scrapes
     *
     * @param string $username
     * @param string $error
     * @return array<string, mixed>
     */
    private function createErrorResult(string $username, string $error): array
    {
        return [
            'username' => $username,
            'name' => null,
            'bio' => null,
            'likes' => 0,
            'followers' => 0,
            'posts' => 0,
            'verified' => false,
            'is_public' => true,
            'is_private' => false,
            'page_title' => null,
            'meta_description' => null,
            'scraped_at' => now()->toISOString(),
            'method' => 'javascript-error',
            'error' => $error
        ];
    }
}
