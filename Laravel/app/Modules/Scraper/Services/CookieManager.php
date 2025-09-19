<?php

namespace App\Modules\Scraper\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Cookie Manager Service for OnlyFans
 *
 * Automatically generates and manages session cookies for public profile scraping
 * No manual authentication required - handles cookie generation automatically
 */
class CookieManager
{
    private const CACHE_KEY = 'onlyfans_session_cookie';
    private const CACHE_TTL = 3600; // 1 hour
    private const COOKIE_SCRIPT = 'cookie-generator.js';

    /**
     * Get a valid session cookie, generating one if necessary
     */
    public function getValidSessionCookie(): ?string
    {
        // Check cache first
        $cachedCookie = Cache::get(self::CACHE_KEY);
        if ($cachedCookie && $this->isCookieValid($cachedCookie)) {
            Log::info('Using cached session cookie');
            return $cachedCookie;
        }

        // Generate new cookie
        $newCookie = $this->generateNewCookie();
        if ($newCookie) {
            Cache::put(self::CACHE_KEY, $newCookie, self::CACHE_TTL);
            Log::info('Generated and cached new session cookie');
            return $newCookie;
        }

        Log::warning('Failed to generate session cookie');
        return null;
    }

    /**
     * Generate a new session cookie using Playwright
     */
    private function generateNewCookie(): ?string
    {
        try {
            Log::info('Generating new OnlyFans session cookie...');

            $scriptPath = base_path(self::COOKIE_SCRIPT);

            // Build environment variables for proxy support
            $envVars = '';
            if (env('ONLYFANS_PROXIES')) {
                $envVars .= ' ONLYFANS_PROXIES="' . env('ONLYFANS_PROXIES') . '"';
            }

            $command = "export{$envVars} && node {$scriptPath}";
            Log::info("Executing cookie generation command: {$command}");

            $output = shell_exec($command . ' 2>&1');

            if ($output) {
                // Parse JSON output
                $lines = explode("\n", $output);
                foreach ($lines as $line) {
                    if (strpos($line, '{"success":') === 0) {
                        $result = json_decode($line, true);
                        if ($result && $result['success'] && isset($result['session_cookie'])) {
                            Log::info('Successfully generated session cookie');
                            return $result['session_cookie'];
                        }
                    }
                }

                Log::error('Failed to parse cookie generation output: ' . substr($output, 0, 500));
            } else {
                Log::error('Cookie generation script failed to execute');
            }

        } catch (\Exception $e) {
            Log::error('Cookie generation failed: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Check if a cookie is still valid (basic validation)
     */
    private function isCookieValid(string $cookie): bool
    {
        // Basic validation - check if cookie looks valid
        return strlen($cookie) > 10 && !strpos($cookie, 'expired') && !strpos($cookie, 'invalid');
    }

    /**
     * Clear cached cookie (force regeneration)
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        Log::info('Cleared cached session cookie');
    }

    /**
     * Get cookie statistics
     */
    public function getStats(): array
    {
        $cachedCookie = Cache::get(self::CACHE_KEY);

        return [
            'has_cached_cookie' => !empty($cachedCookie),
            'cache_ttl' => self::CACHE_TTL,
            'cookie_length' => $cachedCookie ? strlen($cachedCookie) : 0,
            'is_valid' => $cachedCookie ? $this->isCookieValid($cachedCookie) : false,
        ];
    }
}
