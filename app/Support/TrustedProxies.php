<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Parses the TRUSTED_PROXIES setting (comma-separated IPs/CIDRs, plus the keywords `private`, `*` and `none`). Without trusted proxies, behind nginx/Caddy every visitor appears to come from
 * the proxy's IP: IP-based rate limits collapse into one shared bucket and HTTPS detection (HSTS, Secure cookies) fails.
 */
final class TrustedProxies
{
    /**
     * Loopback and private ranges: the proxy of a Docker network, a Kubernetes ingress or a PaaS router lives there.
     * Safe as long as only your own proxy can reach the app (never expose the app port directly).
     */
    public const array PRIVATE_RANGES = ['127.0.0.0/8', '::1', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', 'fc00::/7'];

    /** @return list<string>|string|null  null = trust nobody */
    public static function parse(?string $value, bool $production): array|string|null
    {
        $value = trim((string) $value);

        if ($value === '') {
            return $production ? ['127.0.0.1', '::1'] : null;
        }

        if ($value === '*') {
            return '*';
        }

        if (strtolower($value) === 'none') {
            return null;
        }

        $list = [];
        foreach (explode(',', $value) as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }
            array_push($list, ...(strtolower($item) === 'private' ? self::PRIVATE_RANGES : [$item]));
        }

        return $list === [] ? null : array_values(array_unique($list));
    }
}
