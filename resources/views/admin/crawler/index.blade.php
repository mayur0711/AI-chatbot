@extends('admin.layouts.app')

@section('title', 'Website Crawler')

@section('breadcrumbs')
    <a href="{{ route('admin.overview') }}" class="hover:text-mirage">Overview</a>
    <span class="text-mirage/35">/</span>
    <span class="font-medium text-mirage">Website Crawler</span>
@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-mirage">Website Crawler</h1>
        <p class="mt-1 text-sm text-mirage/75">Crawl approved public URLs or sitemaps with SSRF protection. Pages are staged for manual approval and never auto-indexed.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 space-y-6">
            {{-- Approved Websites & Rules --}}
            @foreach ($websites as $website)
                <div class="bg-white rounded-xl border border-wild-border p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-wild-sand">
                        <div>
                            <h2 class="text-base font-semibold text-mirage">{{ $website->name }}</h2>
                            <p class="text-xs text-mirage/65 font-mono">{{ $website->base_url }} · Host: {{ $website->allowed_host }}</p>
                        </div>
                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $website->is_active ? 'bg-emerald-50 text-emerald-900 border-emerald-200' : 'bg-wild-sand text-mirage/70 border-wild-border' }}">
                            {{ $website->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('admin.crawler.patterns', $website) }}" class="mt-4 space-y-4">
                        @csrf
                        @method('PATCH')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-mirage/65 mb-1">Include Paths (one per line)</label>
                                <textarea name="include_patterns" rows="3" class="block w-full rounded-lg border border-wild-border px-3 py-2 text-xs font-mono text-mirage focus:border-blaze focus:outline-none">{{ implode("\n", $website->include_patterns ?? ['/']) }}</textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-mirage/65 mb-1">Exclude Paths (one per line)</label>
                                <textarea name="exclude_patterns" rows="3" class="block w-full rounded-lg border border-wild-border px-3 py-2 text-xs font-mono text-mirage focus:border-blaze focus:outline-none">{{ implode("\n", $website->exclude_patterns ?? []) }}</textarea>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2">
                                <label for="freq-{{ $website->id }}" class="text-xs font-medium text-mirage/80">Recrawl Schedule:</label>
                                <select id="freq-{{ $website->id }}" name="crawl_frequency" class="rounded-lg border border-wild-border bg-white px-2.5 py-1.5 text-xs text-mirage focus:border-blaze focus:outline-none">
                                    @foreach (['manual' => 'Manual only', 'daily' => 'Daily', 'weekly' => 'Weekly'] as $val => $label)
                                        <option value="{{ $val }}" @selected($website->crawl_frequency === $val)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="rounded-lg border border-wild-border bg-white px-3.5 py-1.5 text-xs font-semibold text-mirage hover:bg-wild-sand">
                                Save Crawl Rules
                            </button>
                        </div>
                    </form>
                </div>
            @endforeach

            {{-- Crawl History --}}
            <div class="bg-white rounded-xl border border-wild-border overflow-hidden">
                <div class="px-5 py-3.5 border-b border-wild-border bg-wild-sand/60">
                    <h2 class="text-sm font-semibold text-mirage">Crawl History</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-wild-border text-sm">
                        <thead class="bg-wild-sand/40 text-left text-xs font-semibold uppercase tracking-wider text-mirage/70">
                            <tr>
                                <th class="px-5 py-3">Target</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Results</th>
                                <th class="px-5 py-3">Started (UTC)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-wild-sand bg-white">
                            @forelse ($runs as $run)
                                @php
                                    $badge = match ($run->status) {
                                        'completed' => 'bg-emerald-50 text-emerald-900 border-emerald-200',
                                        'failed' => 'bg-red-50 text-red-900 border-red-200',
                                        default => 'bg-wild-sand text-mirage border-wild-border',
                                    };
                                @endphp
                                <tr>
                                    <td class="px-5 py-3">
                                        <div class="font-mono text-xs text-mirage break-all">{{ $run->target_url }}</div>
                                        <div class="text-xs text-mirage/60">Mode: {{ strtoupper($run->mode) }}</div>
                                        @if ($run->error_message)
                                            <div class="mt-1 text-xs text-red-700">{{ $run->error_message }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3">
                                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $badge }}">{{ ucfirst($run->status) }}</span>
                                    </td>
                                    <td class="px-5 py-3 text-xs text-mirage/80 tabular-nums">
                                        {{ $run->pages_discovered }} found · {{ $run->pages_staged }} staged · {{ $run->pages_updated }} updated · {{ $run->pages_removed }} removed
                                    </td>
                                    <td class="px-5 py-3 text-xs text-mirage/65 tabular-nums whitespace-nowrap">
                                        {{ $run->started_at ? $run->started_at->format('Y-m-d H:i') : 'Queued' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-sm text-mirage/65">No crawl runs recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Start Crawl Card --}}
        <div class="bg-white rounded-xl border border-wild-border p-6">
            <h2 class="text-base font-semibold text-mirage mb-1">Run Approved Crawl</h2>
            <p class="text-xs text-mirage/70 mb-4">Only approved hosts are permitted. Restricted paths (`/team`, `/leadership`, `/careers`, `/hr`) are automatically blocked.</p>

            <form method="POST" action="{{ route('admin.crawler.crawl') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="website_id" class="block text-sm font-medium text-mirage mb-1">Approved Website</label>
                    <select id="website_id" name="website_id" class="block w-full rounded-lg border border-wild-border bg-white px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none">
                        @foreach ($websites as $website)
                            <option value="{{ $website->id }}">{{ $website->allowed_host }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="mode" class="block text-sm font-medium text-mirage mb-1">Crawl Mode</label>
                    <select id="mode" name="mode" class="block w-full rounded-lg border border-wild-border bg-white px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none">
                        <option value="url">Single Public Page URL</option>
                        <option value="sitemap">XML Sitemap URL</option>
                    </select>
                </div>
                <div>
                    <label for="target_url" class="block text-sm font-medium text-mirage mb-1">Target URL</label>
                    <input id="target_url" name="target_url" type="url" required value="{{ old('target_url', 'https://thevisiontech.com/services') }}" class="block w-full rounded-lg border border-wild-border px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none">
                </div>
                <button type="submit" class="w-full rounded-lg bg-blaze px-4 py-2 text-sm font-semibold text-mirage hover:bg-blaze-dark hover:text-white focus:outline-none focus:ring-2 focus:ring-mirage">
                    Queue Crawl
                </button>
            </form>
        </div>
    </div>
@endsection
