<?php

namespace App\Modules\Scraper\Services;

use App\Modules\ProxyHttp\Contracts\HttpClientInterface;
use App\Modules\Scraper\Contracts\CloudflareBypassInterface;
use Exception;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class CloudflareBypass implements CloudflareBypassInterface
{
    public function __construct(
        private HttpClientInterface $httpClient,
    ) {
    }

    /**
     * Attempt to bypass Cloudflare using alternative methods.
     */
    public function attemptBypass(string $url) : ?Response
    {
        // Method 1: Try with different user agent and headers
        $response = Http::withHeaders([
            'User-Agent'                => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Accept'                    => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language'           => 'en-US,en;q=0.5',
            'Accept-Encoding'           => 'gzip, deflate',
            'Connection'                => 'keep-alive',
            'Upgrade-Insecure-Requests' => '1',
        ])->timeout(30)->get($url);

        if ($response->successful() && !$this->isCloudflareChallenge($response->body())) {
            return $response;
        }

        // Method 2: Try with mobile user agent
        $response = Http::withHeaders([
            'User-Agent'      => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Mobile/15E148 Safari/604.1',
            'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language' => 'en-US,en;q=0.9',
        ])->timeout(30)->get($url);

        if ($response->successful() && !$this->isCloudflareChallenge($response->body())) {
            return $response;
        }

        // Method 3: Try with session-based approach (visit homepage first)
        $homepageResponse = $this->visitHomepageFirst($url);
        if ($homepageResponse && !$this->isCloudflareChallenge($homepageResponse->body())) {
            return $homepageResponse;
        }

        // Method 4: Try alternative endpoints
        $alternativeResponse = $this->tryAlternativeEndpoints($url);
        if ($alternativeResponse && !$this->isCloudflareChallenge($alternativeResponse->body())) {
            return $alternativeResponse;
        }

        // Method 5: Try with curl and advanced options
        $curlResponse = $this->tryCurlBypass($url);
        if ($curlResponse && !$this->isCloudflareChallenge($curlResponse->body())) {
            return $curlResponse;
        }

        // Method 6: Try API endpoints
        $apiResponse = $this->tryApiEndpoints($url);
        if ($apiResponse && !$this->isCloudflareChallenge($apiResponse->body())) {
            return $apiResponse;
        }

        // Method 5: Try with proxy and enhanced headers
        $response = $this->tryWithProxyAndHeaders($url);
        if ($response && $response->successful() && !$this->isCloudflareChallenge($response->body())) {
            return $response;
        }

        // Method 6: Try with session simulation
        $response = $this->tryWithSessionSimulation($url);
        if ($response && $response->successful() && !$this->isCloudflareChallenge($response->body())) {
            return $response;
        }

        return null;
    }

    /**
     * Check if response contains Cloudflare challenge.
     */
    public function isCloudflareChallenge(string $html) : bool
    {
        return $this->httpClient->isCloudflareChallenge($html);
    }

    /**
     * Visit homepage first to establish session, then visit target URL.
     */
    private function visitHomepageFirst(string $targetUrl) : ?Response
    {
        try {
            $parsedUrl = parse_url($targetUrl);
            if (!is_array($parsedUrl) || !isset($parsedUrl['scheme'], $parsedUrl['host'])) {
                throw new \Exception('Invalid URL format');
            }
            $homepageUrl = $parsedUrl['scheme'] . '://' . $parsedUrl['host'] . '/';

            // First visit homepage
            $homepageResponse = Http::withHeaders([
                'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.9',
            ])->timeout(15)->get($homepageUrl);

            if (!$homepageResponse->successful()) {
                return null;
            }

            // Wait a bit to simulate human behavior
            usleep(rand(500000, 1500000)); // 0.5-1.5 seconds

            // Now visit the target URL with session
            $response = Http::withHeaders([
                'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.9',
                'Referer'         => $homepageUrl,
            ])->timeout(30)->get($targetUrl);

            return $response->successful() ? $response : null;

        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Try alternative endpoints or URL variations.
     */
    private function tryAlternativeEndpoints(string $url) : ?Response
    {
        try {
            // Try with www subdomain
            $wwwUrl = str_replace('://onlyfans.com', '://www.onlyfans.com', $url);
            if ($wwwUrl !== $url) {
                $response = Http::withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    'Accept'     => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                ])->timeout(30)->get($wwwUrl);

                if ($response->successful() && !$this->isCloudflareChallenge($response->body())) {
                    return $response;
                }
            }

            // Try with different protocol
            $httpUrl = str_replace('https://', 'http://', $url);
            if ($httpUrl !== $url) {
                $response = Http::withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    'Accept'     => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                ])->timeout(30)->get($httpUrl);

                if ($response->successful() && !$this->isCloudflareChallenge($response->body())) {
                    return $response;
                }
            }

            return null;

        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Try bypass using curl with advanced options.
     */
    private function tryCurlBypass(string $url) : ?Response
    {
        try {
            $ch = curl_init();

            curl_setopt_array($ch, [
                CURLOPT_URL            => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 5,
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                CURLOPT_HTTPHEADER     => [
                    'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
                    'Accept-Language: en-US,en;q=0.9',
                    'Accept-Encoding: gzip, deflate, br',
                    'Cache-Control: no-cache',
                    'Pragma: no-cache',
                    'Sec-Ch-Ua: "Not_A Brand";v="8", "Chromium";v="120", "Google Chrome";v="120"',
                    'Sec-Ch-Ua-Mobile: ?0',
                    'Sec-Ch-Ua-Platform: "Windows"',
                    'Sec-Fetch-Dest: document',
                    'Sec-Fetch-Mode: navigate',
                    'Sec-Fetch-Site: none',
                    'Sec-Fetch-User: ?1',
                    'Upgrade-Insecure-Requests: 1',
                    'DNT: 1',
                ],
                CURLOPT_ENCODING     => '', // Enable automatic decompression
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_2_0, // Try HTTP/2
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error    = curl_error($ch);

            curl_close($ch);

            if ($error) {
                return null;
            }

            if ($response === false || $httpCode !== 200) {
                return null;
            }

            // Create a mock response object
            return new class ((string) $response, $httpCode) extends Response {
                private string $body;
                private int $status;

                public function __construct(string $body, int $status)
                {
                    $this->body   = $body;
                    $this->status = $status;
                }

                public function body()
                {
                    return $this->body;
                }

                public function status()
                {
                    return $this->status;
                }

                public function successful()
                {
                    return $this->status >= 200 && $this->status < 300;
                }
            };

        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Try accessing profile data through API endpoints.
     */
    private function tryApiEndpoints(string $url) : ?Response
    {
        try {
            // Extract username from URL
            $parsedUrl = parse_url($url);
            if (!is_array($parsedUrl) || !isset($parsedUrl['path'], $parsedUrl['scheme'], $parsedUrl['host'])) {
                return null;
            }
            $pathParts = explode('/', trim($parsedUrl['path'], '/'));
            $username  = end($pathParts);

            if (empty($username)) {
                return null;
            }

            $baseUrl = $parsedUrl['scheme'] . '://' . $parsedUrl['host'];

            // Try different API endpoints that might be less protected
            $apiEndpoints = [
                $baseUrl . '/api2/v2/users/' . $username,
                $baseUrl . '/api/users/' . $username,
                $baseUrl . '/api/v1/users/' . $username,
                $baseUrl . '/api/profile/' . $username,
                $baseUrl . '/api/public/' . $username,
            ];

            foreach ($apiEndpoints as $endpoint) {
                $response = Http::withHeaders([
                    'User-Agent'       => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    'Accept'           => 'application/json, text/plain, */*',
                    'Accept-Language'  => 'en-US,en;q=0.9',
                    'Referer'          => $url,
                    'X-Requested-With' => 'XMLHttpRequest',
                ])->timeout(15)->get($endpoint);

                if ($response->successful() && !$this->isCloudflareChallenge($response->body())) {
                    return $response;
                }
            }

            return null;

        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Try bypass with proxy and enhanced headers.
     */
    private function tryWithProxyAndHeaders(string $url) : ?Response
    {
        try {
            $proxy = config('services.onlyfans.local_proxy');
            if (!$proxy) {
                return null;
            }

            $response = Http::withHeaders([
                'User-Agent'                => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept'                    => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
                'Accept-Language'           => 'en-US,en;q=0.9',
                'Accept-Encoding'           => 'gzip, deflate, br',
                'Cache-Control'             => 'no-cache',
                'Pragma'                    => 'no-cache',
                'Sec-Ch-Ua'                 => '"Not_A Brand";v="8", "Chromium";v="120", "Google Chrome";v="120"',
                'Sec-Ch-Ua-Mobile'          => '?0',
                'Sec-Ch-Ua-Platform'        => '"Windows"',
                'Sec-Fetch-Dest'            => 'document',
                'Sec-Fetch-Mode'            => 'navigate',
                'Sec-Fetch-Site'            => 'none',
                'Sec-Fetch-User'            => '?1',
                'Upgrade-Insecure-Requests' => '1',
                'DNT'                       => '1',
                'Connection'                => 'keep-alive',
            ])->withOptions([
                'proxy'   => $proxy,
                'timeout' => 30,
                'verify'  => false,
            ])->get($url);

            return $response;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Try bypass with session simulation.
     */
    private function tryWithSessionSimulation(string $url) : ?Response
    {
        try {
            // First visit homepage to get cookies
            $homepageResponse = Http::withHeaders([
                'User-Agent'                => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept'                    => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language'           => 'en-US,en;q=0.9',
                'Accept-Encoding'           => 'gzip, deflate, br',
                'Connection'                => 'keep-alive',
                'Upgrade-Insecure-Requests' => '1',
            ])->timeout(30)->get('https://onlyfans.com');

            // Wait a bit to simulate human behavior
            usleep(random_int(1000000, 3000000)); // 1-3 seconds

            // Now try the target URL with cookies from homepage
            $response = Http::withHeaders([
                'User-Agent'                => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept'                    => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
                'Accept-Language'           => 'en-US,en;q=0.9',
                'Accept-Encoding'           => 'gzip, deflate, br',
                'Cache-Control'             => 'no-cache',
                'Pragma'                    => 'no-cache',
                'Referer'                   => 'https://onlyfans.com/',
                'Connection'                => 'keep-alive',
                'Upgrade-Insecure-Requests' => '1',
            ])->timeout(30)->get($url);

            return $response;
        } catch (Exception $e) {
            return null;
        }
    }
}
