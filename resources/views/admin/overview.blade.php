@extends('admin.layouts.app')

@section('title', 'Overview')

@section('breadcrumbs')
    <span class="font-medium text-mirage">Overview</span>
@endsection

@section('content')
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-mirage">Dashboard Overview</h1>
            <p class="mt-1 text-sm text-mirage/70">Operational status for The Vision Tech AI Customer Support &amp; Sales Assistant.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a
                href="{{ route('admin.knowledge') }}"
                class="inline-flex items-center rounded-lg border border-wild-border bg-white px-3.5 py-2 text-sm font-medium text-mirage hover:bg-wild-sand focus:outline-none focus:ring-2 focus:ring-blaze"
            >
                Knowledge Base
            </a>
            <a
                href="{{ route('admin.settings') }}"
                class="inline-flex items-center rounded-lg bg-blaze px-3.5 py-2 text-sm font-semibold text-mirage hover:bg-blaze-dark hover:text-white focus:outline-none focus:ring-2 focus:ring-mirage focus:ring-offset-2 transition-colors"
            >
                Chatbot Settings
            </a>
        </div>
    </div>

    {{-- Real operational summary (zero fabricated metrics) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <a href="{{ route('admin.conversations') }}" class="group bg-white rounded-xl border border-wild-border p-5 hover:border-blaze transition-colors focus:outline-none focus:ring-2 focus:ring-blaze">
            <p class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Conversations</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-mirage">{{ $stats['conversations'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-mirage/65 group-hover:text-mirage">{{ ($stats['conversations'] ?? 0) > 0 ? 'View transcripts' : 'No conversations recorded yet' }}</p>
        </a>

        <a href="{{ route('admin.leads') }}" class="group bg-white rounded-xl border border-wild-border p-5 hover:border-blaze transition-colors focus:outline-none focus:ring-2 focus:ring-blaze">
            <p class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Project Leads</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-mirage">{{ $stats['leads'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-mirage/65 group-hover:text-mirage">{{ ($stats['leads'] ?? 0) > 0 ? 'Review enquiries' : 'No enquiries submitted yet' }}</p>
        </a>

        <a href="{{ route('admin.knowledge') }}" class="group bg-white rounded-xl border border-wild-border p-5 hover:border-blaze transition-colors focus:outline-none focus:ring-2 focus:ring-blaze">
            <p class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Approved Knowledge</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-mirage">{{ $stats['approved_knowledge'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-mirage/65 group-hover:text-mirage">{{ ($stats['approved_knowledge'] ?? 0) > 0 ? 'Manage approved sources' : 'No indexed sources yet' }}</p>
        </a>

        <div class="bg-white rounded-xl border border-wild-border p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Widget Status</p>
            <div class="mt-2 flex items-center gap-2">
                <span class="inline-block h-2 w-2 rounded-full bg-blaze" aria-hidden="true"></span>
                <p class="text-base font-semibold text-mirage">Not connected</p>
            </div>
            <p class="mt-1 text-xs text-mirage/65">Embed scheduled for Phase 08 &amp; 12</p>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-wild-border p-6 sm:p-8">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 pb-5 border-b border-wild-sand">
            <div>
                <h2 class="text-base font-semibold text-mirage">Platform Foundation Ready</h2>
                <p class="mt-1 max-w-2xl text-sm text-mirage/75">
                    Admin authentication, role-based access control, and audit logging are active. Real-time conversation, lead, and knowledge metrics will populate here as each module is connected.
                </p>
            </div>
            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-wild-sand px-3 py-1 text-xs font-semibold text-mirage border border-wild-border">
                <span class="h-1.5 w-1.5 rounded-full bg-blaze" aria-hidden="true"></span>
                Auth &amp; RBAC Active
            </span>
        </div>

        <dl class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Private Storage</dt>
                <dd class="mt-1 text-mirage">Isolated knowledge disk configured</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Queue &amp; Scheduler</dt>
                <dd class="mt-1 text-mirage">Database queue driver &amp; UTC timestamps</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Next Milestone</dt>
                <dd class="mt-1 text-mirage">Phase 03 — Core database &amp; services</dd>
            </div>
        </dl>
    </div>
@endsection
