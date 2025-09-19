<?php

namespace Tests\E2E;

use App\Modules\Scraper\Contracts\OnlyFansScraperInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * E2E Tests for OnlyFans Scraper
 *
 * ⚠️  MANUAL EXECUTION ONLY ⚠️
 *
 * These tests are designed to be run manually and are excluded from the main test suite.
 * They validate the scraper functionality with real HTML samples and CLI execution.
 *
 * To run these tests manually:
 * ./vendor/bin/phpunit --testsuite=E2E
 *
 * These tests are robust and validate:
 * - Profile structure and data types
 * - Non-empty values when expected
 * - CLI script functionality
 * - JSON output format
 */

class OnlyFansScraperTest extends TestCase
{
    /** @var array<string, string> */
    private static array $cachedHtml                        = [];
    private static ?OnlyFansScraperInterface $cachedScraper = null;

    private function getCachedHtml(string $sampleFile) : string
    {
        if (!isset(self::$cachedHtml[$sampleFile])) {
            $path = base_path($sampleFile);
            $this->assertFileExists($path, 'Sample HTML file not found: ' . $sampleFile);
            self::$cachedHtml[$sampleFile] = (string) file_get_contents($path);
        }

        return self::$cachedHtml[$sampleFile];
    }

    private function getCachedScraper() : OnlyFansScraperInterface
    {
        if (self::$cachedScraper === null) {
            self::$cachedScraper = app()->make(OnlyFansScraperInterface::class);
        }

        return self::$cachedScraper;
    }

    #[DataProvider('profileSamplesProvider')]
    public function test_scrape_profiles_from_samples(string $username, string $sampleFile, bool $expectsLikes, bool $expectsFollowers) : void
    {
        $html    = $this->getCachedHtml($sampleFile);
        $scraper = $this->getCachedScraper();
        $result  = $scraper->scrapeProfile($username, $html);

        // Validate basic structure
        $this->assertArrayHasKey('username', $result, 'Result should have username key');
        $this->assertArrayHasKey('name', $result, 'Result should have name key');
        $this->assertArrayHasKey('bio', $result, 'Result should have bio key');
        $this->assertArrayHasKey('likes', $result, 'Result should have likes key');
        $this->assertArrayHasKey('followers', $result, 'Result should have followers key');

        // Validate username matches
        $this->assertSame($username, $result['username'], 'Username should match input');

        // Validate name exists and is not empty
        $this->assertNotNull($result['name'], 'Name should not be null');
        $this->assertNotEmpty(trim($result['name']), 'Name should not be empty');

        // Validate bio exists and is not empty
        $this->assertNotNull($result['bio'], 'Bio should not be null');
        $this->assertNotEmpty(trim($result['bio']), 'Bio should not be empty');

        // Validate likes
        $this->assertIsInt($result['likes'], 'Likes should be an integer');
        if ($expectsLikes) {
            $this->assertGreaterThan(0, $result['likes'], 'Likes should be greater than 0 when expected');
        }

        // Validate followers
        $this->assertIsInt($result['followers'], 'Followers should be an integer');
        if ($expectsFollowers) {
            $this->assertGreaterThan(0, $result['followers'], 'Followers should be greater than 0 when expected');
        }
    }

    #[DataProvider('profileSamplesProvider')]
    public function test_cli_scraper_via_bin_real_request(string $username, string $sampleFile, bool $expectsLikes, bool $expectsFollowers) : void
    {
        $php    = PHP_BINARY;
        $script = base_path('bin/scrape-onlyfans');
        $this->assertFileExists($script, 'CLI script not found: bin/scrape-onlyfans');

        // Use HTML sample file for testing instead of real HTTP request
        $htmlPath = base_path($sampleFile);
        $this->assertFileExists($htmlPath, 'Sample HTML file not found: ' . $sampleFile);

        // Set environment variables for testing
        $env = [
            'APP_ENV'       => 'testing',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE'   => ':memory:',
        ];

        $envVars = [];
        foreach ($env as $key => $value) {
            $envVars[] = escapeshellarg($key) . '=' . escapeshellarg($value);
        }
        $cmd = 'env ' . implode(' ', $envVars) . ' ' . escapeshellarg($php) . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($username) . ' --html=' . escapeshellarg($htmlPath) . ' --json';

        $output   = [];
        $exitCode = 0;
        exec($cmd . ' 2>&1', $output, $exitCode);

        $this->assertSame(0, $exitCode, "CLI exited with non-zero code {$exitCode}. Output: \n" . implode("\n", $output));
        $json = trim(implode("\n", $output));
        $this->assertNotSame('', $json, 'CLI produced empty output');

        $data = json_decode($json, true);
        $this->assertIsArray($data, 'CLI did not output valid JSON: ' . $json);

        // Validate basic structure
        $this->assertArrayHasKey('username', $data, 'CLI output should have username key');
        $this->assertArrayHasKey('name', $data, 'CLI output should have name key');
        $this->assertArrayHasKey('bio', $data, 'CLI output should have bio key');
        $this->assertArrayHasKey('likes', $data, 'CLI output should have likes key');
        $this->assertArrayHasKey('followers', $data, 'CLI output should have followers key');

        // Validate username matches
        $this->assertSame($username, $data['username'], 'CLI username should match input');

        // Validate name exists and is not empty
        $this->assertNotNull($data['name'], 'CLI name should not be null');
        $this->assertNotEmpty(trim($data['name']), 'CLI name should not be empty');

        // Validate bio exists and is not empty
        $this->assertNotNull($data['bio'], 'CLI bio should not be null');
        $this->assertNotEmpty(trim($data['bio']), 'CLI bio should not be empty');

        // Validate likes
        $this->assertIsInt($data['likes'], 'CLI likes should be an integer');
        if ($expectsLikes) {
            $this->assertGreaterThan(0, $data['likes'], 'CLI likes should be greater than 0 when expected');
        }

        // Validate followers
        $this->assertIsInt($data['followers'], 'CLI followers should be an integer');
        if ($expectsFollowers) {
            $this->assertGreaterThan(0, $data['followers'], 'CLI followers should be greater than 0 when expected');
        }
    }

    /**
     * @return array<string, array<string, bool|string>>
     */
    public static function profileSamplesProvider() : array
    {
        return [
            'nitatv' => [
                'username'         => 'nitatv',
                'sampleFile'       => 'tests/E2E/Samples/nitatv.html',
                'expectsLikes'     => true,  // This profile should have likes
                'expectsFollowers' => false,  // This profile has 0 followers
            ],
            'oftv' => [
                'username'         => 'oftv',
                'sampleFile'       => 'tests/E2E/Samples/oftv.html',
                'expectsLikes'     => true,  // This profile should have likes
                'expectsFollowers' => true,  // This profile should have followers
            ],
        ];
    }
}
