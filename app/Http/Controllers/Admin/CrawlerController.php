<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\CrawlWebsiteJob;
use App\Models\Admin;
use App\Models\CrawlRun;
use App\Models\KnowledgeSource;
use App\Models\Website;
use App\Services\AdminActivityLogger;
use App\Services\Crawler\SsrfGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

class CrawlerController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', KnowledgeSource::class);

        $websites = Website::query()->orderBy('name')->get();
        $runs = CrawlRun::query()
            ->with(['website:id,name,allowed_host', 'triggeredBy:id,name'])
            ->latest('created_at')
            ->paginate(15);

        return view('admin.crawler.index', [
            'websites' => $websites,
            'runs' => $runs,
        ]);
    }

    public function crawl(Request $request, SsrfGuard $guard, AdminActivityLogger $logger): RedirectResponse
    {
        Gate::authorize('create', KnowledgeSource::class);

        $validated = $request->validate([
            'website_id' => ['required', 'integer', 'exists:websites,id'],
            'mode' => ['required', 'in:url,sitemap'],
            'target_url' => ['required', 'url:http,https', 'max:512'],
        ]);

        $website = Website::findOrFail($validated['website_id']);

        if (! $website->is_active) {
            return redirect()->route('admin.crawler')
                ->withErrors(['target_url' => 'The selected website is currently inactive.']);
        }

        try {
            $guard->validateUrl($validated['target_url'], $website->allowed_host);
        } catch (RuntimeException $e) {
            return redirect()->route('admin.crawler')
                ->withInput()
                ->withErrors(['target_url' => $e->getMessage()]);
        }

        /** @var Admin $actor */
        $actor = Auth::guard('admin')->user();

        $run = CrawlRun::create([
            'website_id' => $website->id,
            'triggered_by' => $actor->id,
            'mode' => $validated['mode'],
            'target_url' => $validated['target_url'],
            'status' => 'queued',
        ]);

        CrawlWebsiteJob::dispatch($website->id, $validated['mode'], $validated['target_url'], $actor->id, $run->id);

        $logger->log($actor, 'crawler.run_queued', Website::class, $website->id, [
            'mode' => $validated['mode'],
            'target_url' => $validated['target_url'],
        ], $request);

        return redirect()->route('admin.crawler')
            ->with('status', 'Crawl job queued. Discovered pages will appear in Knowledge Base as Pending Review.');
    }

    public function updatePatterns(Request $request, Website $website, AdminActivityLogger $logger): RedirectResponse
    {
        Gate::authorize('create', KnowledgeSource::class);

        $validated = $request->validate([
            'crawl_frequency' => ['required', 'in:manual,daily,weekly'],
            'include_patterns' => ['nullable', 'string', 'max:2000'],
            'exclude_patterns' => ['nullable', 'string', 'max:2000'],
        ]);

        $parseLines = static fn (?string $raw): array => array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', (string) $raw) ?: [])
        ));

        $website->forceFill([
            'crawl_frequency' => $validated['crawl_frequency'],
            'include_patterns' => $parseLines($validated['include_patterns'] ?? '/'),
            'exclude_patterns' => $parseLines($validated['exclude_patterns'] ?? ''),
        ])->save();

        /** @var Admin $actor */
        $actor = Auth::guard('admin')->user();
        $logger->log($actor, 'crawler.patterns_updated', Website::class, $website->id, [
            'crawl_frequency' => $website->crawl_frequency,
        ], $request);

        return redirect()->route('admin.crawler')
            ->with('status', "Updated crawl rules for {$website->allowed_host}.");
    }
}
