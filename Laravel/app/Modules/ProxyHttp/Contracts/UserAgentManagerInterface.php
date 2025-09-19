<?php

namespace App\Modules\ProxyHttp\Contracts;

interface UserAgentManagerInterface
{
    /**
     * Get random user agent from pool.
     */
    public function getRandomUserAgent() : string;

    /**
     * Initialize user agent pool for better rotation.
     */
    public function initializeUserAgentPool() : void;

    /**
     * Get all available user agents.
     *
     * @return array<string>
     */
    public function getUserAgents() : array;
}
