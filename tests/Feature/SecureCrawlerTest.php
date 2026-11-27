<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Chatbot;
use App\Models\KnowledgeSource;
use App\Models\KnowledgeStoreAssignment;
use App\Models\Website;
use App\Services\AdminActivityLogger;
use App\Services\Crawler\SafeHttpFetcher;
use App\Services\Crawler\SecureCrawlerService;
use App\Services\Crawler\SsrfGuard;
use App\Services\Knowledge\SecurityScreener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SecureCrawlerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('knowledge');
    }

    public function test_ssrf_guard_blocks_private_loopback_metadata_and_non_http_schemes(): void
    {
        $guard = new SsrfGuard(fn (string $host): array => match ($host) {
            'rebind.example.com' => ['127.0.0.1'],
            'meta.example.com' => ['169.254.169.254'],
            'private.example.com' => ['10.0.0.12'],
            default => ['93.184.216.34'],
        });

        $blockedUrls = [
            'file:///etc/passwd',
            'ftp://thevisiontech.com/file',
            'http://localhost/admin',
            'http://127.0.0.1/status',
            'http://169.254.169.254/latest/meta-data/',
            'http://metadata.google.internal/computeMetadata/v1/',
            'http://[::1]/',
            'https://user:pass@thevisiontech.com/',
            'https://thevisiontech.com:8443/services',
            'https://rebind.example.com/test',
            'https://meta.example.com/test',
            'https://private.example.com/test',
        ];

        foreach ($blockedUrls as $url) {
            try {
                $guard->validateUrl($url);
                $this->fail("Expected SsrfGuard to block {$url}");
            } catch (RuntimeException) {
                $this->assertTrue(true);
            }
        }

        $valid = $guard->validateUrl('https://thevisiontech.com/services', 'thevisiontech.com');
        $this->assertSame('thevisiontech.com', $valid['host']);
        $this->assertSame(['93.184.216.34'], $valid['resolved_ips']);
    }

    public function test_ssrf_guard_blocks_restricted_paths(): void
    {
        $guard = new SsrfGuard(fn (): array => ['93.184.216.34']);

        $this->assertFalse($guard->isPathAllowed('https://thevisiontech.com/about-us/team', ['/'], []));
        $this->assertFalse($guard->isPathAllowed('https://thevisiontech.com/team', ['/'], []));
        $this->assertFalse($guard->isPathAllowed('https://thevisiontech.com/leadership', ['/'], []));
        $this->assertFalse($guard->isPathAllowed('https://thevisiontech.com/careers', ['/'], []));
        $this->assertFalse($guard->isPathAllowed('https://thevisiontech.com/hr/policy', ['/'], []));
        $this->assertTrue($guard->isPathAllowed('https://thevisiontech.com/services', ['/'], []));
    }

    public function test_safe_http_fetcher_blocks_redirects_to_metadata_or_unapproved_hosts(): void
    {
        Http::fake([
            'https://thevisiontech.com/redirect-meta' => Http::response('', 302, [
                'Location' => 'http://169.254.169.254/latest/meta-data/',
            ]),
        ]);

        $guard = new SsrfGuard(fn (): array => ['93.184.216.34']);
        $fetcher = new SafeHttpFetcher($guard);

        $this->expectException(RuntimeException::class);
        $fetcher->fetch('https://thevisiontech.com/redirect-meta', 'thevisiontech.com');
    }

    public function test_crawler_stages_approved_sitemap_pages_without_auto_indexing_and_deactivates_removed(): void
    {
        $chatbot = Chatbot::factory()->defaultBot()->create();
        $website = Website::factory()->create([
            'chatbot_id' => $chatbot->id,
            'base_url' => 'https://thevisiontech.com',
            'allowed_host' => 'thevisiontech.com',
            'include_patterns' => ['/'],
            'exclude_patterns' => ['/private'],
        ]);

        Http::fake([
            'https://thevisiontech.com/robots.txt' => Http::response("User-agent: *\nDisallow: /blocked-by-robots\n", 200, ['Content-Type' => 'text/plain']),
            'https://thevisiontech.com/sitemap.xml' => Http::response(
                '<?xml version="1.0" encoding="UTF-8"?><urlset><url><loc>https://thevisiontech.com/services</loc></url><url><loc>https://thevisiontech.com/team</loc></url><url><loc>https://thevisiontech.com/blocked-by-robots</loc></url><url><loc>https://thevisiontech.com/removed-page</loc></url></urlset>',
                200,
                ['Content-Type' => 'application/xml']
            ),
            'https://thevisiontech.com/services' => Http::response(
                '<html><head><title>Services | The Vision Tech</title></head><body><nav>Menu</nav><main><h1>Shopify Services</h1><p>Custom store builds.</p></main><footer>Footer</footer></body></html>',
                200,
                ['Content-Type' => 'text/html']
            ),
            'https://thevisiontech.com/removed-page' => Http::response('Not Found', 404, ['Content-Type' => 'text/html']),
        ]);

        $existingRemoved = KnowledgeSource::factory()->approved()->create([
            'chatbot_id' => $chatbot->id,
            'website_id' => $website->id,
            'type' => 'webpage',
            'source_url' => 'https://thevisiontech.com/removed-page',
        ]);
        $assignment = KnowledgeStoreAssignment::create([
            'chatbot_id' => $chatbot->id,
            'knowledge_source_id' => $existingRemoved->id,
            'vector_store_id' => 'vs_123',
            'status' => 'active',
        ]);

        $guard = new SsrfGuard(fn (): array => ['93.184.216.34']);
        $crawler = new SecureCrawlerService(
            $guard,
            new SafeHttpFetcher($guard),
            app(SecurityScreener::class),
            app(AdminActivityLogger::class),
        );

        $run = $crawler->run($website, 'sitemap', 'https://thevisiontech.com/sitemap.xml');

        $this->assertSame('completed', $run->status);
        $this->assertSame(1, $run->pages_staged);
        $this->assertSame(1, $run->pages_removed);

        $staged = KnowledgeSource::where('source_url', 'https://thevisiontech.com/services')->firstOrFail();
        $this->assertSame('pending_review', $staged->status);
        $this->assertDatabaseMissing('knowledge_sources', ['source_url' => 'https://thevisiontech.com/team']);
        $this->assertDatabaseMissing('knowledge_sources', ['source_url' => 'https://thevisiontech.com/blocked-by-robots']);

        $this->assertSame('deactivated', $existingRemoved->fresh()->status);
        $this->assertSame('removed', $assignment->fresh()->status);
    }

    public function test_admin_crawler_rejects_unapproved_hosts(): void
    {
        $admin = Admin::factory()->create();
        $chatbot = Chatbot::factory()->defaultBot()->create();
        $website = Website::factory()->create([
            'chatbot_id' => $chatbot->id,
            'base_url' => 'https://thevisiontech.com',
            'allowed_host' => 'thevisiontech.com',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.crawler.crawl'), [
                'website_id' => $website->id,
                'mode' => 'url',
                'target_url' => 'https://evil.example.com/steal',
            ])
            ->assertSessionHasErrors('target_url');
    }
}
