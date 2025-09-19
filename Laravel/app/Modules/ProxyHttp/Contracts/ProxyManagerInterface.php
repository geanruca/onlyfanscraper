<?php

namespace App\Modules\ProxyHttp\Contracts;

interface ProxyManagerInterface
{
    /**
     * Get next proxy in rotation.
     */
    public function getNextProxy() : ?string;

    /**
     * Check if proxy server is available.
     */
    public function isProxyAvailable(string $proxy) : bool;

    /**
     * Load proxy list from configuration.
     */
    public function loadProxies() : void;

    /**
     * Get all available proxies.
     *
     * @return array<string>
     */
    public function getProxies() : array;
}
