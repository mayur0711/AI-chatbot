@extends('admin.layouts.app')

@section('title', 'Analytics')

@section('breadcrumbs')
    <a href="{{ route('admin.overview') }}" class="hover:text-mirage">Overview</a>
    <span class="text-mirage/35">/</span>
    <span class="font-medium text-mirage">Analytics</span>
@endsection

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-mirage">Analytics &amp; Reporting</h1>
            <p class="mt-1 text-sm text-mirage/75">Operational metrics computed directly from recorded conversations, leads, feedback, and usage logs (UTC).</p>
        </div>

        <a
            href="{{ route('admin.analytics.export', request()->query()) }}"
            class="inline-flex items-center rounded-lg bg-mirage px-3.5 py-2 text-sm font-semibold text-white hover:bg-mirage-light"
        >
            Export CSV Summary
        </a>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.analytics') }}" class="mb-6 bg-white rounded-xl border border-wild-border p-4 flex flex-wrap items-end gap-3">
        <div>
            <label for="from" class="block text-xs font-semibold uppercase tracking-wider text-mirage/65 mb-1">From (UTC)</label>
            <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="block rounded-lg border border-wild-border px-3 py-1.5 text-sm text-mirage focus:border-blaze focus:outline-none">
        </div>
        <div>
            <label for="to" class="block text-xs font-semibold uppercase tracking-wider text-mirage/65 mb-1">To (UTC)</label>
            <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="block rounded-lg border border-wild-border px-3 py-1.5 text-sm text-mirage focus:border-blaze focus:outline-none">
        </div>
        <div>
            <label for="status" class="block text-xs font-semibold uppercase tracking-wider text-mirage/65 mb-1">Conversation Status</label>
            <select id="status" name="status" class="block rounded-lg border border-wild-border bg-white px-3 py-1.5 text-sm text-mirage focus:border-blaze focus:outline-none">
                <option value="">All statuses</option>
                @foreach (['open', 'resolved', 'archived'] as $st)
                    <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="service" class="block text-xs font-semibold uppercase tracking-wider text-mirage/65 mb-1">Lead Service</label>
            <input id="service" name="service" type="text" value="{{ $filters['service'] ?? '' }}" placeholder="e.g. Shopify" class="block rounded-lg border border-wild-border px-3 py-1.5 text-sm text-mirage focus:border-blaze focus:outline-none">
        </div>
        <button type="submit" class="rounded-lg bg-blaze px-4 py-1.5 text-sm font-semibold text-mirage hover:bg-blaze-dark hover:text-white">
            Apply Filters
        </button>
    </form>

    {{-- Primary KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-wild-border p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Total Conversations</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-mirage">{{ $metrics['total_conversations'] }}</p>
            <p class="mt-1 text-xs text-mirage/65">
                {{ $metrics['open_conversations'] }} open · {{ $metrics['resolved_conversations'] }} resolved
            </p>
        </div>

        <div class="bg-white rounded-xl border border-wild-border p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Leads &amp; Conversion</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-mirage">{{ $metrics['total_leads'] }}</p>
            <p class="mt-1 text-xs text-mirage/65">{{ $metrics['lead_conversion_rate'] }}% (leads / total conversations)</p>
        </div>

        <div class="bg-white rounded-xl border border-wild-border p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Avg Response Time</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-mirage">{{ $metrics['avg_response_time_ms'] }} ms</p>
            <p class="mt-1 text-xs text-mirage/65">{{ $metrics['failed_ai_requests'] }} failed AI requests</p>
        </div>

        <div class="bg-white rounded-xl border border-wild-border p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Estimated API Cost</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-mirage">${{ number_format($metrics['estimated_cost_usd'], 4) }}</p>
            <p class="mt-1 text-xs text-mirage/65">Estimate only (not provider invoice)</p>
        </div>
    </div>

    {{-- Feedback & Token Usage Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <div class="bg-white rounded-xl border border-wild-border p-5">
            <h2 class="text-sm font-semibold text-mirage mb-3">Visitor Feedback Distribution</h2>
            @php
                $totalFb = $metrics['feedback_positive'] + $metrics['feedback_negative'];
                $posPct = $totalFb > 0 ? round(($metrics['feedback_positive'] / $totalFb) * 100) : 0;
            @endphp
            <div class="flex items-center justify-between text-xs text-mirage/75 mb-2">
                <span>Useful: <strong class="text-mirage tabular-nums">{{ $metrics['feedback_positive'] }}</strong></span>
                <span>Not useful: <strong class="text-mirage tabular-nums">{{ $metrics['feedback_negative'] }}</strong></span>
            </div>
            <div class="h-2.5 w-full rounded-full bg-wild-sand overflow-hidden">
                <div class="h-full bg-blaze" style="width: {{ $posPct }}%"></div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-wild-border p-5">
            <h2 class="text-sm font-semibold text-mirage mb-3">Token &amp; File Search Usage</h2>
            <dl class="grid grid-cols-3 gap-4 text-sm">
                <div>
                    <dt class="text-xs text-mirage/60">Input Tokens</dt>
                    <dd class="mt-1 font-semibold tabular-nums text-mirage">{{ number_format($metrics['input_tokens']) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-mirage/60">Output Tokens</dt>
                    <dd class="mt-1 font-semibold tabular-nums text-mirage">{{ number_format($metrics['output_tokens']) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-mirage/60">File Searches</dt>
                    <dd class="mt-1 font-semibold tabular-nums text-mirage">{{ number_format($metrics['file_search_calls']) }}</dd>
                </div>
            </dl>
        </div>
    </div>

    {{-- Breakdowns --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-wild-border overflow-hidden">
            <div class="px-5 py-3.5 border-b border-wild-border bg-wild-sand/60">
                <h2 class="text-sm font-semibold text-mirage">Conversations by Day (UTC)</h2>
            </div>
            <div class="p-5">
                @forelse ($metrics['conversations_by_day'] as $row)
                    <div class="flex items-center justify-between py-1.5 text-sm border-b border-wild-sand last:border-0">
                        <span class="font-mono text-xs text-mirage/80">{{ $row['day'] }}</span>
                        <span class="font-semibold tabular-nums text-mirage">{{ $row['total'] }}</span>
                    </div>
                @empty
                    <p class="text-sm text-mirage/65">No conversations recorded for this range.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-xl border border-wild-border overflow-hidden">
            <div class="px-5 py-3.5 border-b border-wild-border bg-wild-sand/60">
                <h2 class="text-sm font-semibold text-mirage">Service Enquiry Distribution</h2>
            </div>
            <div class="p-5">
                @forelse ($metrics['service_distribution'] as $row)
                    <div class="flex items-center justify-between py-1.5 text-sm border-b border-wild-sand last:border-0">
                        <span class="text-mirage">{{ $row['service'] }}</span>
                        <span class="font-semibold tabular-nums text-mirage">{{ $row['total'] }}</span>
                    </div>
                @empty
                    <p class="text-sm text-mirage/65">No lead enquiries recorded for this range.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-xl border border-wild-border overflow-hidden">
            <div class="px-5 py-3.5 border-b border-wild-border bg-wild-sand/60">
                <h2 class="text-sm font-semibold text-mirage">Most Common Questions</h2>
            </div>
            <div class="p-5">
                @forelse ($metrics['common_questions'] as $row)
                    <div class="flex items-start justify-between gap-4 py-1.5 text-sm border-b border-wild-sand last:border-0">
                        <span class="text-mirage/85 line-clamp-2">{{ $row['question'] }}</span>
                        <span class="font-semibold tabular-nums text-mirage shrink-0">{{ $row['total'] }}</span>
                    </div>
                @empty
                    <p class="text-sm text-mirage/65">No visitor questions recorded yet.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-xl border border-wild-border overflow-hidden">
            <div class="px-5 py-3.5 border-b border-wild-border bg-wild-sand/60">
                <h2 class="text-sm font-semibold text-mirage">Unanswered / Failed Questions</h2>
            </div>
            <div class="p-5">
                @forelse ($metrics['unanswered_questions'] as $row)
                    <div class="flex items-start justify-between gap-4 py-1.5 text-sm border-b border-wild-sand last:border-0">
                        <span class="text-mirage/85 line-clamp-2">{{ $row['question'] }}</span>
                        <span class="text-xs font-mono text-mirage/60 shrink-0">{{ $row['created_at'] }}</span>
                    </div>
                @empty
                    <p class="text-sm text-mirage/65">No unanswered or failed AI responses recorded.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
