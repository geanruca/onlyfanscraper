<?php

namespace App\Modules\ProxyHttp\Services;

use App\Modules\ProxyHttp\Contracts\ProxyManagerInterface;

use function count;

use Exception;

use function is_array;

class ProxyManager implements ProxyManagerInterface
{
    /** @var array<string> */
    private array $proxies         = [];
    private int $currentProxyIndex = 0;

    public function __construct()
    {
        $this->loadProxies();
    }

    /**
     * Load proxy list from configuration.
     */
    public function loadProxies() : void
    {
        $proxyConfig   = config('services.onlyfans.proxies', []);
        $this->proxies = is_array($proxyConfig) ? $proxyConfig : [];

        // Add local proxy server if available
        $localProxy = config('services.onlyfans.local_proxy', 'http://localhost:8080');
        if ($this->isProxyAvailable($localProxy)) {
            $this->proxies[] = $localProxy;
        }
    }

    /**
     * Get next proxy in rotation.
     */
    public function getNextProxy() : ?string
    {
        if (empty($this->proxies)) {
            return null;
        }

        $proxy                   = $this->proxies[$this->currentProxyIndex];
        $this->currentProxyIndex = ($this->currentProxyIndex + 1) % count($this->proxies);

        return $proxy;
    }

    /**
     * Check if proxy server is available.
     */
    public function isProxyAvailable(string $proxy) : bool
    {
        try {
            $parsedProxy = parse_url($proxy);
            $host        = $parsedProxy['host'] ?? 'localhost';
            $port        = $parsedProxy['port'] ?? 8080;

            $connection = @fsockopen($host, $port, $errno, $errstr, 1);
            if ($connection) {
                fclose($connection);

                return true;
            }
        } catch (Exception $e) {
            // Proxy not available
        }

        return false;
    }

    /**
     * Get all available proxies.
     *
     * @return array<string>
     */
    public function getProxies() : array
    {
        return $this->proxies;
    }
}
