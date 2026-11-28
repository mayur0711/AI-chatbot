<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateApiRequestGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowedHosts = config('security.api_allowed_hosts', []);
        if ($allowedHosts !== []) {
            $host = strtolower($request->getHost());
            if (! in_array($host, array_map('strtolower', $allowedHosts), true)) {
                return ApiResponse::error('host_not_allowed', 'API access is not permitted on this host.', 403);
            }
        }

        $maxBytes = (int) config('security.max_api_payload_bytes', 32768);
        $contentLength = (int) $request->header('Content-Length', 0);
        if ($contentLength > $maxBytes || strlen($request->getContent()) > $maxBytes) {
            return ApiResponse::error('payload_too_large', 'Request payload exceeds the maximum allowed size.', 413);
        }

        $origin = (string) $request->header('Origin', '');
        $enforceOrigin = (bool) config('security.enforce_widget_origin', false);

        if ($origin !== '') {
            if (! $this->isAllowedOrigin($origin, $request)) {
                return ApiResponse::error('origin_not_allowed', 'Origin is not authorized to access this API.', 403);
            }
        } elseif ($enforceOrigin && ! $request->is('api/v1/health')) {
            return ApiResponse::error('origin_required', 'A valid Origin header is required.', 403);
        }

        return $next($request);
    }

    private function isAllowedOrigin(string $origin, Request $request): bool
    {
        $parsedHost = strtolower((string) parse_url($origin, PHP_URL_HOST));
        if ($parsedHost === '') {
            return false;
        }

        // Allow same-origin requests (e.g. local /widget-demo)
        if ($parsedHost === strtolower($request->getHost())) {
            return true;
        }

        if (app()->environment(['local', 'testing']) && in_array($parsedHost, ['127.0.0.1', 'localhost'], true)) {
            return true;
        }

        $allowedOrigins = config('cors.allowed_origins', []);
        foreach ($allowedOrigins as $allowed) {
            $allowedHost = strtolower((string) (parse_url((string) $allowed, PHP_URL_HOST) ?: $allowed));
            if ($allowedHost !== '' && $parsedHost === $allowedHost) {
                return true;
            }
        }

        return false;
    }
}
