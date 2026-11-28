<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

class EnforceAdminAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowedHosts = config('security.admin_allowed_hosts', []);
        if ($allowedHosts !== []) {
            $host = strtolower($request->getHost());
            $normalized = array_map('strtolower', $allowedHosts);
            if (! in_array($host, $normalized, true)) {
                Log::warning('Blocked admin access from unapproved host.', ['host' => $host]);
                abort(403, 'Admin access is not permitted on this host.');
            }
        }

        $ipAllowlist = config('security.admin_ip_allowlist', []);
        if ($ipAllowlist !== []) {
            $clientIp = (string) $request->ip();
            if (! IpUtils::checkIp($clientIp, $ipAllowlist)) {
                Log::warning('Blocked admin access from non-allowlisted IP.', ['ip' => $clientIp]);
                abort(403, 'Admin access is restricted to approved IP addresses.');
            }
        }

        return $next($request);
    }
}
