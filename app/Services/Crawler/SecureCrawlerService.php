<?php

namespace App\Services\Crawler;

use App\Models\Admin;
use App\Models\CrawlRun;
use App\Models\KnowledgeFile;
use App\Models\KnowledgeSource;
use App\Models\Website;
use App\Services\AdminActivityLogger;
use App\Services\Knowledge\SecurityScreener;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SecureCrawlerService
{
    private const MAX_PAGES_PER_RUN = 25;

    public function __construct(
        private readonly SsrfGuard $guard,
        private readonly SafeHttpFetcher $fetcher,
        private readonly SecurityScreener $screener,
        private readonly AdminActivityLogger $logger,
    ) {}

    public function run(Website $website, string $mode, string $targetUrl, ?Admin $actor = null, ?CrawlRun $existingRun = null): CrawlRun
    {
        $run = $existingRun ?? CrawlRun::create([
            'website_id' => $website->id,
            'triggered_by' => $actor?->id,
            'mode' => $mode,
            'target_url' => $targetUrl,
            'status' => 'running',
            'started_at' => now('UTC'),
        ]);

        if ($existingRun) {
            $run->forceFill(['status' => 'running', 'started_at' => now('UTC')])->save();
        }

        try {
            $this->guard->validateUrl($targetUrl, $website->allowed_host);
            $robots = $this->loadRobotsTxt($website);

            $urls = $mode === 'sitemap'
                ? $this->discoverSitemapUrls($website, $targetUrl, $robots)
                : [$targetUrl];

            $run->forceFill(['pages_discovered' => count($urls)])->save();

            $staged = 0;
            $updated = 0;
            $removed = 0;

            foreach (array_slice($urls, 0, self::MAX_PAGES_PER_RUN) as $pageUrl) {
                if (! $this->guard->isPathAllowed($pageUrl, $website->include_patterns ?? [], $website->exclude_patterns ?? [])) {
                    continue;
                }

                if (! $robots->isAllowed($pageUrl)) {
                    continue;
                }

                $result = $this->fetcher->fetch($pageUrl, $website->allowed_host);

                if ($result['status'] === 404 || $result['status'] === 410) {
                    $removed += $this->deactivateRemovedUrl($website, $pageUrl);

                    continue;
                }

                if ($result['status'] < 200 || $result['status'] >= 300) {
                    continue;
                }

                $outcome = $this->stagePage($website, $result['final_url'], $result['body']);
                if ($outcome === 'staged') {
                    $staged++;
                } elseif ($outcome === 'updated') {
                    $updated++;
                }
            }

            $website->forceFill(['last_crawled_at' => now('UTC')])->save();

            $run->forceFill([
                'status' => 'completed',
                'pages_staged' => $staged,
                'pages_updated' => $updated,
                'pages_removed' => $removed,
                'finished_at' => now('UTC'),
            ])->save();

            if ($actor) {
                $this->logger->log($actor, 'crawler.run_completed', Website::class, $website->id, [
                    'mode' => $mode,
                    'discovered' => $run->pages_discovered,
                    'staged' => $staged,
                    'updated' => $updated,
                    'removed' => $removed,
                ]);
            }
        } catch (Throwable $e) {
            $run->forceFill([
                'status' => 'failed',
                'error_message' => substr($e->getMessage(), 0, 500),
                'finished_at' => now('UTC'),
            ])->save();
        }

        return $run->fresh();
    }

    private function loadRobotsTxt(Website $website): RobotsTxtParser
    {
        try {
            $robotsUrl = rtrim($website->base_url, '/').'/robots.txt';
            $res = $this->fetcher->fetch($robotsUrl, $website->allowed_host);

            if ($res['status'] >= 200 && $res['status'] < 300) {
                return RobotsTxtParser::parse($res['body']);
            }
        } catch (Throwable) {
            // If robots.txt is unreachable, treat as no additional disallow rules beyond SsrfGuard.
        }

        return RobotsTxtParser::parse('');
    }

    /**
     * @return list<string>
     */
    private function discoverSitemapUrls(Website $website, string $sitemapUrl, RobotsTxtParser $robots): array
    {
        $res = $this->fetcher->fetch($sitemapUrl, $website->allowed_host);
        if ($res['status'] < 200 || $res['status'] >= 300) {
            return [];
        }

        $dom = new DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($res['body'], LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $loaded) {
            return [];
        }

        $urls = [];
        foreach ($dom->getElementsByTagName('loc') as $loc) {
            $candidate = trim($loc->textContent);
            if ($candidate === '') {
                continue;
            }
            try {
                $this->guard->validateUrl($candidate, $website->allowed_host);
                if ($this->guard->isPathAllowed($candidate, $website->include_patterns ?? [], $website->exclude_patterns ?? []) && $robots->isAllowed($candidate)) {
                    $urls[] = $candidate;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return array_values(array_unique($urls));
    }

    private function stagePage(Website $website, string $url, string $html): string
    {
        [$title, $cleanText] = $this->extractReadableText($html, $url);
        if ($cleanText === '') {
            return 'skipped';
        }

        $normalized = "# {$title}\nSource: {$url}\n\n{$cleanText}";
        $checksum = hash('sha256', $normalized);
        $screening = $this->screener->screen($normalized);

        $existing = KnowledgeSource::query()
            ->where('chatbot_id', $website->chatbot_id)
            ->where('source_url', $url)
            ->first();

        if ($existing && $existing->checksum === $checksum) {
            return 'unchanged';
        }

        return DB::transaction(function () use ($website, $url, $title, $normalized, $checksum, $screening, $existing): string {
            $disk = Storage::disk('knowledge');
            $outcome = $existing ? 'updated' : 'staged';

            $source = $existing ?? new KnowledgeSource([
                'chatbot_id' => $website->chatbot_id,
                'website_id' => $website->id,
                'type' => 'webpage',
                'source_url' => $url,
                'category' => 'services',
            ]);

            $source->forceFill([
                'title' => $title,
                'status' => 'pending_review',
                'checksum' => $checksum,
                'security_flags' => $screening,
            ])->save();

            $path = "extracted/{$website->chatbot_id}/crawl-{$source->id}.txt";
            $disk->put($path, $normalized);

            KnowledgeFile::updateOrCreate(
                ['knowledge_source_id' => $source->id],
                [
                    'disk' => 'knowledge',
                    'original_path' => $path,
                    'extracted_text_path' => $path,
                    'original_filename' => 'crawled-page.txt',
                    'mime_type' => 'text/plain',
                    'file_size_bytes' => strlen($normalized),
                    'checksum' => $checksum,
                ]
            );

            return $outcome;
        });
    }

    private function deactivateRemovedUrl(Website $website, string $url): int
    {
        $source = KnowledgeSource::query()
            ->where('chatbot_id', $website->chatbot_id)
            ->where('source_url', $url)
            ->where('status', '!=', 'deactivated')
            ->first();

        if (! $source) {
            return 0;
        }

        $source->forceFill(['status' => 'deactivated'])->save();
        $source->storeAssignments()->update([
            'status' => 'removed',
            'last_synced_at' => now('UTC'),
        ]);

        return 1;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function extractReadableText(string $html, string $fallbackTitle): array
    {
        $dom = new DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xpath = new DOMXPath($dom);
        $titleNode = $xpath->query('//title')->item(0);
        $title = $titleNode ? trim($titleNode->textContent) : $fallbackTitle;
        $title = substr(preg_replace('/\s+/', ' ', $title) ?? $fallbackTitle, 0, 200);

        foreach ($xpath->query('//script|//style|//noscript|//svg|//nav|//footer|//header|//aside') ?: [] as $node) {
            $node->parentNode?->removeChild($node);
        }

        $main = $xpath->query('//main')->item(0) ?? $xpath->query('//body')->item(0);
        $text = $main ? $main->textContent : $dom->textContent;
        $text = str_replace(["\r\n", "\r"], "\n", (string) $text);
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return [$title, trim($text)];
    }
}
