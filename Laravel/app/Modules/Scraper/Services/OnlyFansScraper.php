<?php

namespace App\Modules\Scraper\Services;

use App\Modules\ProxyHttp\Contracts\HttpClientInterface;
use App\Modules\Scraper\Contracts\CloudflareBypassInterface;
use App\Modules\Scraper\Contracts\OnlyFansScraperInterface;
use App\Modules\Scraper\Contracts\ProfileParserInterface;
use Exception;
use Throwable;

/**
 * Class OnlyFansScraper
 *
 * Scrapes public-facing information from an OnlyFans profile page.
 * This implementation uses dependency injection to separate concerns
 * and improve maintainability.
 */
class OnlyFansScraper implements OnlyFansScraperInterface
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private CloudflareBypassInterface $cloudflareBypass,
        private ProfileParserInterface $profileParser,
    ) {
    }

    /**
     * Scrape a single profile by username.
     *
     * Note: OnlyFans may restrict access to profile details without
     * authentication. This method best-effort parses whatever is publicly
     * available. It also supports injecting raw HTML (for tests) by passing
     * $html.
     *
     * @param string $username
     * @param string|null $html Optional HTML to parse instead of performing an HTTP request.
     *
     * @return array<string, mixed>
     */
    public function scrapeProfile(string $username, ?string $html = null) : array
    {
        $baseUrl = (string)config('services.onlyfans.base_url', 'https://onlyfans.com');
        $url     = rtrim($baseUrl, '/') . '/' . ltrim($username, '/');

        try {
            // If HTML is provided (for testing), use it directly
            if ($html !== null) {
                return $this->profileParser->parseProfile($username, $html, $url);
            }

            // Try browser-based scraping first
            echo "Attempting browser-based scraping...\n";
            $browserResult = $this->tryBrowserScraping($username);
            if ($browserResult && !$this->isEmptyResult($browserResult)) {
                echo "Browser scraping successful!\n";

                return $browserResult;
            }

            // Fallback to HTTP client
            echo "Falling back to HTTP client...\n";
            $response = $this->httpClient->makeStealthRequest($url);

            if (! $response->successful()) {
                return $this->buildResult($username, null, null, null, null);
            }

            $html = (string)$response->body();

            // Check if we got a Cloudflare challenge and attempt bypass
            if ($this->httpClient->isCloudflareChallenge($html)) {
                $bypassResponse = $this->cloudflareBypass->attemptBypass($url);
                if ($bypassResponse && $bypassResponse->successful()) {
                    $html = (string)$bypassResponse->body();
                } else {
                    // If bypass fails, return empty result
                    return $this->buildResult($username, null, null, null, null);
                }
            }

            return $this->profileParser->parseProfile($username, $html, $url);
        } catch (Throwable $e) {
            return $this->buildResult($username, null, null, null, null);
        }
    }

    /**
     * Return a small static list of usernames to scrape.
     *
     * @return array<int, string>
     */
    public function searchProfilesToScrape() : array
    {
        // Minimal deterministic sample list; replace with real discovery logic as needed.
        return [
            'onlyfans',
            'oftv',
            'nitatv',
        ];
    }


    /**
     * Try browser-based scraping.
     *
     * @return array<string, mixed>|null
     */
    private function tryBrowserScraping(string $username) : ?array
    {
        try {
            // Use public Playwright scraper (no authentication required)
            echo "🔗 Using public Playwright scraper...\n";
            $playwrightScraper = new PublicPlaywrightScraper();
            $result            = $playwrightScraper->scrapeProfile($username);

            if ($this->hasRealData($result)) {
                echo "✅ Public Playwright scraping successful!\n";

                return $result;
            }

            echo "❌ Public Playwright scraping returned empty data\n";

            return null;
        } catch (Exception $e) {
            echo 'Playwright scraping failed: ' . $e->getMessage() . "\n";

            return null;
        }
    }

    /**
     * Check if result is empty.
     *
     * @param array<string, mixed> $result
     */
    private function isEmptyResult(array $result) : bool
    {
        return empty($result['name']) && empty($result['bio']) && $result['likes'] === 0 && $result['followers'] === 0;
    }

    /**
     * Check if result has real data.
     *
     * @param array<string, mixed> $result
     */
    private function hasRealData(array $result) : bool
    {
        return !empty($result['name']) || !empty($result['bio']) || $result['likes'] > 0 || $result['followers'] > 0;
    }

    /**
     * Build a standardized result array.
     *
     * @return array<string, mixed>
     */
    private function buildResult(string $username, ?string $name, ?string $bio, ?int $likes, ?int $followers) : array
    {
        return [
            'username'  => $username,
            'name'      => $name,
            'bio'       => $bio,
            'likes'     => $likes     ?? 0,
            'followers' => $followers ?? 0,
        ];
    }
}
