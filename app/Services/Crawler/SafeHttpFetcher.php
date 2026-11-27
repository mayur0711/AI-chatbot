<?php

namespace App\Services\Crawler;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class SafeHttpFetcher
{
    private const MAX_REDIRECTS = 3;

    private const MAX_BYTES = 2_097_152; // 2 MB

    private const TIMEOUT_SECONDS = 15;

    private const ALLOWED_CONTENT_TYPES = [
        'text/html',
        'application/xhtml+xml',
        'application/xml',
        'text/xml',
        'text/plain',
    ];

    public function __construct(
        private readonly SsrfGuard $guard,
    ) {}

    /**
     * @return array{status: int, final_url: string, content_type: string, body: string}
     */
    public function fetch(string $url, ?string $expectedHost = null): array
    {
        $currentUrl = $url;

        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $validated = $this->guard->validateUrl($currentUrl, $expectedHost);
            $pinnedIp = $validated['resolved_ips'][0];

            $response = Http::withOptions([
                'allow_redirects' => false,
                'timeout' => self::TIMEOUT_SECONDS,
                'connect_timeout' => 8,
                'curl' => [
                    CURLOPT_RESOLVE => ["{$validated['host']}:{$validated['port']}:{$pinnedIp}"],
                ],
            ])
                ->withHeaders([
                    'User-Agent' => config('services.crawler.user_agent', 'VisionTechKnowledgeCrawler/1.0'),
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,text/plain;q=0.8',
                ])
                ->get($currentUrl);

            $status = $response->status();

            if ($status >= 300 && $status < 400) {
                $location = $response->header('Location');
                if (! $location) {
                    throw new RuntimeException('Redirect response missing Location header.');
                }

                $currentUrl = $this->resolveRedirectUrl($currentUrl, $location);

                continue;
            }

            $body = $response->body();
            if (strlen($body) > self::MAX_BYTES) {
                throw new RuntimeException('Response exceeds maximum allowed size (2 MB).');
            }

            $rawContentType = strtolower((string) $response->header('Content-Type'));
            $mime = trim(explode(';', $rawContentType)[0]);

            if ($status >= 200 && $status < 300 && $mime !== '' && ! in_array($mime, self::ALLOWED_CONTENT_TYPES, true)) {
                throw new RuntimeException("Blocked content type: {$mime}.");
            }

            return [
                'status' => $status,
                'final_url' => $currentUrl,
                'content_type' => $mime,
                'body' => $body,
            ];
        }

        throw new RuntimeException('Too many redirects.');
    }

    private function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        if (str_starts_with($location, 'http://') || str_starts_with($location, 'https://')) {
            return $location;
        }

        $parts = parse_url($baseUrl);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        $path = str_starts_with($location, '/') ? $location : '/'.ltrim($location, '/');

        return "{$scheme}://{$host}{$path}";
    }
}
