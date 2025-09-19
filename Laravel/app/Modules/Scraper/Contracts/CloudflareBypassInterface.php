<?php

namespace App\Modules\Scraper\Contracts;

use Illuminate\Http\Client\Response;

interface CloudflareBypassInterface
{
    /**
     * Attempt to bypass Cloudflare using alternative methods.
     */
    public function attemptBypass(string $url) : ?Response;

    /**
     * Check if response contains Cloudflare challenge.
     */
    public function isCloudflareChallenge(string $html) : bool;
}
