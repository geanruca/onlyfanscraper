<?php

namespace App\Modules\ProxyHttp\Contracts;

use Illuminate\Http\Client\Response;

interface HttpClientInterface
{
    /**
     * Make a stealth HTTP request with advanced bypass techniques.
     */
    public function makeStealthRequest(string $url) : Response;

    /**
     * Make a request with specific headers and options.
     *
     * @param array<string, string> $headers
     * @param array<string, mixed> $options
     */
    public function makeRequest(string $url, array $headers = [], array $options = []) : Response;

    /**
     * Check if response contains Cloudflare challenge.
     */
    public function isCloudflareChallenge(string $html) : bool;
}
