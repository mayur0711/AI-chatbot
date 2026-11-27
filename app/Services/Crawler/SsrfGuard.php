<?php

namespace App\Services\Crawler;

use Closure;
use RuntimeException;

class SsrfGuard
{
    private const BLOCKED_HOSTS = [
        'localhost',
        'localhost.localdomain',
        'metadata.google.internal',
        'metadata',
        '169.254.169.254',
    ];

    private const MANDATORY_EXCLUDED_SEGMENTS = [
        '/team',
        '/employees',
        '/employee',
        '/leadership',
        '/board',
        '/founder',
        '/founders',
        '/hr',
        '/careers',
        '/internal',
        '/admin',
        '/wp-admin',
    ];

    /** @var Closure(string): list<string>|null */
    private ?Closure $dnsResolver;

    /**
     * @param  (Closure(string): list<string>)|null  $dnsResolver
     */
    public function __construct(?Closure $dnsResolver = null)
    {
        $this->dnsResolver = $dnsResolver;
    }

    /**
     * @return array{url: string, host: string, port: int, resolved_ips: list<string>}
     */
    public function validateUrl(string $url, ?string $expectedHost = null): array
    {
        $parts = parse_url(trim($url));
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new RuntimeException('Invalid URL format.');
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new RuntimeException("Blocked URL scheme: {$scheme}. Only HTTP and HTTPS are allowed.");
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new RuntimeException('URLs containing embedded credentials are prohibited.');
        }

        $host = strtolower(trim($parts['host'], '[]'));

        if (in_array($host, self::BLOCKED_HOSTS, true) || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new RuntimeException("Blocked host: {$host}.");
        }

        if ($expectedHost !== null && $host !== strtolower($expectedHost)) {
            throw new RuntimeException("Host {$host} does not match approved host {$expectedHost}.");
        }

        $port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);
        if (! in_array($port, [80, 443], true)) {
            throw new RuntimeException("Blocked port {$port}. Only standard ports 80 and 443 are allowed.");
        }

        $ips = $this->resolveHost($host);
        if ($ips === []) {
            throw new RuntimeException("Unable to resolve DNS for host {$host}.");
        }

        foreach ($ips as $ip) {
            if (! $this->isPublicIp($ip)) {
                throw new RuntimeException("Blocked non-public IP address ({$ip}) resolved for {$host}.");
            }
        }

        return [
            'url' => trim($url),
            'host' => $host,
            'port' => $port,
            'resolved_ips' => $ips,
        ];
    }

    public function isPublicIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        // Additional explicit checks for IPv4-mapped IPv6 and link-local/multicast ranges
        if (str_contains($ip, ':')) {
            $lower = strtolower($ip);
            if (str_starts_with($lower, 'fe80:') || str_starts_with($lower, 'fc') || str_starts_with($lower, 'fd') || str_starts_with($lower, 'ff') || $lower === '::1') {
                return false;
            }
        } else {
            $long = ip2long($ip);
            if ($long === false) {
                return false;
            }
            // 0.0.0.0/8, 100.64.0.0/10 (CGNAT), 169.254.0.0/16 (link-local/metadata), 224.0.0.0/4 (multicast)
            $blockedCidrs = [
                ['0.0.0.0', 8],
                ['100.64.0.0', 10],
                ['169.254.0.0', 16],
                ['224.0.0.0', 4],
            ];
            foreach ($blockedCidrs as [$subnet, $bits]) {
                $mask = -1 << (32 - $bits);
                if (($long & $mask) === (ip2long($subnet) & $mask)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @param  list<string>  $includePatterns
     * @param  list<string>  $excludePatterns
     */
    public function isPathAllowed(string $url, array $includePatterns = [], array $excludePatterns = []): bool
    {
        $path = strtolower((string) (parse_url($url, PHP_URL_PATH) ?: '/'));

        foreach (self::MANDATORY_EXCLUDED_SEGMENTS as $segment) {
            $slug = ltrim($segment, '/');
            if (preg_match('#/(?:'.preg_quote($slug, '#').')(?:/|$)#i', $path) === 1) {
                return false;
            }
        }

        foreach ($excludePatterns as $pattern) {
            $norm = strtolower(trim((string) $pattern));
            if ($norm !== '' && ($path === $norm || str_starts_with($path, rtrim($norm, '/').'/'))) {
                return false;
            }
        }

        if ($includePatterns === []) {
            return true;
        }

        foreach ($includePatterns as $pattern) {
            $norm = strtolower(trim((string) $pattern));
            if ($norm === '/' || ($norm !== '' && str_starts_with($path, $norm))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function resolveHost(string $host): array
    {
        if ($this->dnsResolver !== null) {
            return ($this->dnsResolver)($host);
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }

        $ips = [];
        $aRecords = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (is_array($aRecords)) {
            foreach ($aRecords as $record) {
                if (isset($record['ip'])) {
                    $ips[] = $record['ip'];
                } elseif (isset($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }

        if ($ips === []) {
            $fallback = @gethostbynamel($host);
            if (is_array($fallback)) {
                $ips = $fallback;
            }
        }

        return array_values(array_unique($ips));
    }
}
