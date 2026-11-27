@extends('admin.layouts.app')

@section('title', 'Activity Logs')

@section('breadcrumbs')
    <a href="{{ route('admin.overview') }}" class="hover:text-slate-900">Overview</a>
    <span class="text-slate-300">/</span>
    <span class="font-medium text-slate-900">Activity Logs</span>
@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Activity Logs</h1>
        <p class="mt-1 text-sm text-slate-600">Audit trail of authentication and privileged administrative actions (UTC).</p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Timestamp (UTC)</th>
                        <th class="px-5 py-3">Actor</th>
                        <th class="px-5 py-3">Action</th>
                        <th class="px-5 py-3">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-5 py-3 text-xs text-slate-500 tabular-nums">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="px-5 py-3 text-slate-900">{{ $log->admin?->email ?? ($log->metadata['email'] ?? 'System') }}</td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-700">{{ $log->action }}</td>
                            <td class="px-5 py-3 text-xs text-slate-500 tabular-nums">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-sm text-slate-500">No activity recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="px-5 py-3 border-t border-slate-200">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection
