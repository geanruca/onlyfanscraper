<?php

namespace App\Modules\Scraper\Services;

use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

class PublicPlaywrightScraper
{
    private const PLAYWRIGHT_SCRIPT = 'app/Modules/Scraper/Assets/Javascript/index.js';

    /**
     * Scrape OnlyFans profile using public Playwright session.
     *
     * @return array<string, mixed>
     */
    public function scrapeProfile(string $username) : array
    {
        try {
            echo "🎭 Starting public Playwright scraping for: {$username}\n";

            $scriptPath = base_path(self::PLAYWRIGHT_SCRIPT);

            if (!file_exists($scriptPath)) {
                throw new Exception('Playwright script not found: ' . $scriptPath);
            }

            echo "🚀 Running public Playwright scraper...\n";

            // Run the unified JavaScript scraper with username argument
            $result = Process::timeout(120)->run("node {$scriptPath} scrape-profile {$username}");

            if (!$result->successful()) {
                $errorOutput = $result->errorOutput();
                echo "❌ Playwright script failed: {$errorOutput}\n";

                throw new Exception('Playwright script failed: ' . $errorOutput);
            }

            $output      = $result->output();
            $profileData = json_decode($output, true);

            if (!$profileData) {
                throw new Exception('Failed to parse Playwright output');
            }

            echo "✅ Public Playwright scraping completed successfully\n";

            return $profileData;

        } catch (Exception $e) {
            echo '❌ Public Playwright scraping failed: ' . $e->getMessage() . "\n";
            Log::error('Public Playwright scraping failed', ['error' => $e->getMessage()]);

            return $this->buildEmptyResult($username, $e->getMessage());
        }
    }

    /**
     * Test the public Playwright scraper.
     *
     * @return array<string, mixed>
     */
    public function testScraper() : array
    {
        try {
            echo "🧪 Testing public Playwright scraper...\n";

            $scriptPath = base_path(self::PLAYWRIGHT_SCRIPT);

            if (!file_exists($scriptPath)) {
                throw new Exception('Playwright script not found: ' . $scriptPath);
            }

            // Run test with 'oftv' username using unified interface
            $result = Process::timeout(120)->run("node {$scriptPath} scrape-profile oftv");

            if (!$result->successful()) {
                $errorOutput = $result->errorOutput();
                echo "❌ Test failed: {$errorOutput}\n";

                return [
                    'success' => false,
                    'error'   => $errorOutput,
                    'output'  => $result->output(),
                ];
            }

            $output      = $result->output();
            $profileData = json_decode($output, true);

            if (!$profileData) {
                throw new Exception('Failed to parse test output');
            }

            echo "✅ Test completed successfully\n";

            return [
                'success' => true,
                'data'    => $profileData,
                'output'  => $output,
            ];

        } catch (Exception $e) {
            echo '❌ Test failed: ' . $e->getMessage() . "\n";

            return [
                'success' => false,
                'error'   => $e->getMessage(),
                'output'  => isset($result) ? $result->output() : '',
            ];
        }
    }

    /**
     * Build empty result when scraping fails.
     *
     * @return array<string, mixed>
     */
    private function buildEmptyResult(string $username, ?string $error = null) : array
    {
        return [
            'username'   => $username,
            'name'       => null,
            'bio'        => null,
            'likes'      => 0,
            'followers'  => 0,
            'posts'      => 0,
            'verified'   => false,
            'error'      => $error,
            'scraped_at' => now()->toISOString(),
            'method'     => 'public_playwright',
        ];
    }
}
