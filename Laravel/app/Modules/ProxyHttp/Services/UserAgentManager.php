<?php

namespace App\Modules\ProxyHttp\Services;

use App\Modules\ProxyHttp\Contracts\UserAgentManagerInterface;

class UserAgentManager implements UserAgentManagerInterface
{
    /** @var array<string> */
    private array $userAgentPool = [];

    public function __construct()
    {
        $this->initializeUserAgentPool();
    }

    /**
     * Initialize user agent pool for better rotation.
     */
    public function initializeUserAgentPool() : void
    {
        $this->userAgentPool = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119.0.0.0 Safari/537.36',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:109.0) Gecko/20100101 Firefox/121.0',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15',
            'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 17_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Mobile/15E148 Safari/604.1',
            'Mozilla/5.0 (Android 14; Mobile; rv:109.0) Gecko/121.0 Firefox/121.0',
        ];
    }

    /**
     * Get random user agent from pool.
     */
    public function getRandomUserAgent() : string
    {
        return $this->userAgentPool[array_rand($this->userAgentPool)];
    }

    /**
     * Get all available user agents.
     *
     * @return array<string>
     */
    public function getUserAgents() : array
    {
        return $this->userAgentPool;
    }
}
