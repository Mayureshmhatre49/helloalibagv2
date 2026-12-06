<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application. Set from config('app.trusted_proxies')
     * in proxies(): the origin is reachable directly, so trusting '*' would let
     * anyone spoof X-Forwarded-For and dodge every IP rate limit.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies;

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;

    /**
     * Only the addresses listed in TRUSTED_PROXIES (comma-separated IPs/CIDRs,
     * i.e. the CDN's) are trusted. Empty: trust no proxy.
     *
     * @return array<int, string>|null
     */
    protected function proxies()
    {
        $proxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) config('app.trusted_proxies'))
        )));

        return $proxies ?: null;
    }
}
