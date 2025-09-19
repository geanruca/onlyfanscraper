<?php

namespace App\Modules\ProxyHttp\Services;

use App\Modules\ProxyHttp\Contracts\HttpClientInterface;
use App\Modules\ProxyHttp\Contracts\ProxyManagerInterface;
use App\Modules\ProxyHttp\Contracts\UserAgentManagerInterface;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class HttpClient implements HttpClientInterface
{
    public function __construct(
        private ProxyManagerInterface $proxyManager,
        private UserAgentManagerInterface $userAgentManager,
    ) {
    }

    /**
     * Make a stealth HTTP request with advanced Cloudflare bypass techniques.
     */
    public function makeStealthRequest(string $url) : Response
    {
        // Add random delay to avoid rate limiting
        $this->addRandomDelay();

        $userAgent = $this->userAgentManager->getRandomUserAgent();

        // Advanced headers to mimic real browser behavior
        $headers = [
            'User-Agent'                => $userAgent,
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
        ];

        // Add referer for subsequent requests
        if (str_contains($url, '/')) {
            $parsedUrl = parse_url($url);
            if (is_array($parsedUrl) && isset($parsedUrl['scheme'], $parsedUrl['host'])) {
                $headers['Referer'] = $parsedUrl['scheme'] . '://' . $parsedUrl['host'] . '/';
            }
        }

        $options = [
            'verify'          => false, // Disable SSL verification (use with caution)
            'timeout'         => 30,
            'connect_timeout' => 10,
            'allow_redirects' => [
                'max'       => 5,
                'strict'    => false,
                'referer'   => true,
                'protocols' => ['http', 'https'],
            ],
        ];

        // Add proxy if available
        $proxy = $this->proxyManager->getNextProxy();
        if ($proxy) {
            $options['proxy'] = $proxy;
        }

        return Http::withHeaders($headers)
            ->withOptions($options)
            ->retry(2, 1000) // Retry with delay
            ->get($url);
    }

    /**
     * Make a request with specific headers and options.
     *
     * @param array<string, string> $headers
     * @param array<string, mixed> $options
     */
    public function makeRequest(string $url, array $headers = [], array $options = []) : Response
    {
        $defaultOptions = [
            'timeout'         => 30,
            'connect_timeout' => 10,
        ];

        $mergedOptions = array_merge($defaultOptions, $options);

        return Http::withHeaders($headers)
            ->withOptions($mergedOptions)
            ->get($url);
    }

    /**
     * Check if response contains Cloudflare challenge.
     */
    public function isCloudflareChallenge(string $html) : bool
    {
        $cloudflareIndicators = [
            'Just a moment...',
            'Checking your browser',
            'cloudflare',
            'cf-browser-verification',
            'cf-challenge',
            'recovery_mode',
            'cf-ray',
        ];

        foreach ($cloudflareIndicators as $indicator) {
            if (stripos($html, $indicator) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Add random delay to avoid rate limiting.
     */
    private function addRandomDelay() : void
    {
        $minDelay = config('services.onlyfans.request_delay_min', 1000);
        $maxDelay = config('services.onlyfans.request_delay_max', 3000);

        $delay = rand($minDelay, $maxDelay);
        usleep($delay * 1000); // Convert to microseconds
    }
}
