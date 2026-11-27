@extends('admin.layouts.app')

@section('title', 'Conversations')

@section('breadcrumbs')
    <a href="{{ route('admin.overview') }}" class="hover:text-mirage">Overview</a>
    <span class="text-mirage/35">/</span>
    <span class="font-medium text-mirage">Conversations</span>
@endsection

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-mirage">Conversations</h1>
            <p class="mt-1 text-sm text-mirage/75">Visitor chat sessions and transcripts.</p>
        </div>

        <form method="GET" action="{{ route('admin.conversations') }}" class="flex items-center gap-2">
            <select name="status" class="rounded-lg border border-wild-border bg-white px-3 py-1.5 text-sm text-mirage focus:border-blaze focus:outline-none">
                <option value="">All statuses</option>
                @foreach (['open', 'resolved', 'archived'] as $st)
                    <option value="{{ $st }}" @selected($statusFilter === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-mirage px-3.5 py-1.5 text-sm font-medium text-white hover:bg-mirage-light">Filter</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-wild-border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-wild-border text-sm">
                <thead class="bg-wild-sand/70 text-left text-xs font-semibold uppercase tracking-wider text-mirage/70">
                    <tr>
                        <th class="px-5 py-3">Conversation ID</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Messages</th>
                        <th class="px-5 py-3">Last Activity (UTC)</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-wild-sand bg-white">
                    @forelse ($conversations as $conv)
                        <tr class="hover:bg-wild-sand/40">
                            <td class="px-5 py-3.5 font-mono text-xs text-mirage">{{ $conv->public_id }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center rounded-full border border-wild-border bg-wild-sand px-2.5 py-0.5 text-xs font-medium text-mirage">
                                    {{ ucfirst($conv->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 tabular-nums text-mirage/80">{{ $conv->messages_count }}</td>
                            <td class="px-5 py-3.5 text-xs text-mirage/65 tabular-nums">{{ $conv->last_message_at?->format('Y-m-d H:i:s') ?? '—' }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('admin.conversations.show', $conv) }}" class="rounded-md border border-wild-border bg-white px-2.5 py-1 text-xs font-medium text-mirage hover:bg-wild-sand">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-mirage/65">No conversations recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($conversations->hasPages())
            <div class="px-5 py-3 border-t border-wild-border">{{ $conversations->links() }}</div>
        @endif
    </div>
@endsection
