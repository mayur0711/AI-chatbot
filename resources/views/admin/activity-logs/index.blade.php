@extends('admin.layouts.app')

@section('title', 'Activity Logs')

@section('breadcrumbs')
    <a href="{{ route('admin.overview') }}" class="hover:text-mirage">Overview</a>
    <span class="text-mirage/35">/</span>
    <span class="font-medium text-mirage">Activity Logs</span>
@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-mirage">Activity Logs</h1>
        <p class="mt-1 text-sm text-mirage/70">Audit trail of authentication and privileged administrative actions (UTC).</p>
    </div>

    <div class="bg-white rounded-xl border border-wild-border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-wild-border text-sm">
                <thead class="bg-wild-sand/70 text-left text-xs font-semibold uppercase tracking-wider text-mirage/70">
                    <tr>
                        <th class="px-5 py-3">Timestamp (UTC)</th>
                        <th class="px-5 py-3">Actor</th>
                        <th class="px-5 py-3">Action</th>
                        <th class="px-5 py-3">Details</th>
                        <th class="px-5 py-3">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-wild-sand bg-white">
                    @forelse ($logs as $log)
                        @php
                            $badgeClass = match (true) {
                                str_contains($log->action, 'failed'), str_contains($log->action, 'throttled') => 'bg-red-50 text-red-900 border-red-200',
                                str_contains($log->action, 'login') => 'bg-emerald-50 text-emerald-900 border-emerald-200',
                                default => 'bg-wild-sand text-mirage border-wild-border',
                            };
                        @endphp
                        <tr class="hover:bg-wild-sand/40">
                            <td class="px-5 py-3 text-xs text-mirage/70 tabular-nums whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="px-5 py-3 text-mirage">{{ $log->admin?->email ?? ($log->metadata['email'] ?? 'System') }}</td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center rounded-md border px-2 py-0.5 font-mono text-xs {{ $badgeClass }}">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-xs text-mirage/75">
                                @if (! empty($log->metadata))
                                    {{ collect($log->metadata)->map(fn ($v, $k) => "{$k}: ".(is_array($v) ? json_encode($v) : (is_bool($v) ? ($v ? 'true' : 'false') : $v)))->implode(' · ') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-5 py-3 text-xs text-mirage/70 tabular-nums whitespace-nowrap">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-sm text-mirage/65">No activity recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="px-5 py-3 border-t border-wild-border">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection
