@extends('admin.layouts.app')

@section('title', 'Security')

@section('breadcrumbs')
    <a href="{{ route('admin.overview') }}" class="hover:text-mirage">Overview</a>
    <span class="text-mirage/35">/</span>
    <span class="font-medium text-mirage">Security</span>
@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-mirage">Security &amp; Confidentiality Controls</h1>
        <p class="mt-1 text-sm text-mirage/75">Super Administrator overview of active guardrails, CORS allowlists, rate limits, and security events.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-wild-border p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Private Knowledge Disk</p>
            <p class="mt-2 text-base font-semibold text-emerald-800">Isolated (Non-Public)</p>
            <p class="mt-1 text-xs text-mirage/65">serve=false · visibility=private</p>
        </div>

        <div class="bg-white rounded-xl border border-wild-border p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Public API Rate Limit</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-mirage">{{ $rateLimitPerMinute }}/min</p>
            <p class="mt-1 text-xs text-mirage/65">Per IP + visitor session</p>
        </div>

        <div class="bg-white rounded-xl border border-wild-border p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-mirage/60">CORS Allowed Origins</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-mirage">{{ count($allowedOrigins) }}</p>
            <p class="mt-1 text-xs font-mono text-mirage/65 truncate">{{ implode(', ', $allowedOrigins) ?: 'None' }}</p>
        </div>

        <div class="bg-white rounded-xl border border-wild-border p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Rejected Sources</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-mirage">{{ $blockedSourcesCount }}</p>
            <p class="mt-1 text-xs text-mirage/65">Excluded from AI corpus</p>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-wild-border overflow-hidden">
        <div class="px-5 py-3.5 border-b border-wild-border bg-wild-sand/60">
            <h2 class="text-sm font-semibold text-mirage">Recent Security Events (UTC)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-wild-border text-sm">
                <thead class="bg-wild-sand/40 text-left text-xs font-semibold uppercase tracking-wider text-mirage/70">
                    <tr>
                        <th class="px-5 py-3">Timestamp (UTC)</th>
                        <th class="px-5 py-3">Action</th>
                        <th class="px-5 py-3">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-wild-sand bg-white">
                    @forelse ($recentSecurityEvents as $event)
                        <tr>
                            <td class="px-5 py-3 text-xs text-mirage/70 tabular-nums">{{ $event->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="px-5 py-3 font-mono text-xs text-mirage">{{ $event->action }}</td>
                            <td class="px-5 py-3 text-xs text-mirage/70 tabular-nums">{{ $event->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-sm text-mirage/65">No security events recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
