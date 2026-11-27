@extends('admin.layouts.app')

@section('title', 'Conversation Transcript')

@section('breadcrumbs')
    <a href="{{ route('admin.overview') }}" class="hover:text-mirage">Overview</a>
    <span class="text-mirage/35">/</span>
    <a href="{{ route('admin.conversations') }}" class="hover:text-mirage">Conversations</a>
    <span class="text-mirage/35">/</span>
    <span class="font-medium text-mirage font-mono text-xs">{{ $conversation->public_id }}</span>
@endsection

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-mirage font-mono">{{ $conversation->public_id }}</h1>
            <p class="mt-1 text-xs text-mirage/70">Status: {{ ucfirst($conversation->status) }} · Started {{ $conversation->started_at?->format('Y-m-d H:i') }} UTC</p>
        </div>
        <a href="{{ route('admin.conversations') }}" class="inline-flex items-center rounded-lg border border-wild-border bg-white px-3.5 py-2 text-sm font-medium text-mirage hover:bg-wild-sand">
            Back to Conversations
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 bg-white rounded-xl border border-wild-border p-5 space-y-4">
            <h2 class="text-sm font-semibold text-mirage border-b border-wild-sand pb-3">Transcript</h2>
            @forelse ($conversation->messages as $msg)
                <div class="flex {{ $msg->role === 'visitor' ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-[80%] rounded-xl px-4 py-2.5 text-sm {{ $msg->role === 'visitor' ? 'bg-mirage text-white' : 'bg-wild-sand text-mirage border border-wild-border' }}">
                        <p class="whitespace-pre-wrap">{{ $msg->content }}</p>
                        <p class="mt-1 text-[11px] opacity-70 tabular-nums">{{ ucfirst($msg->role) }} · {{ $msg->created_at?->format('H:i:s') }} UTC</p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-mirage/65">No messages in this conversation.</p>
            @endforelse
        </div>

        <div class="bg-white rounded-xl border border-wild-border p-5 space-y-4">
            <h2 class="text-sm font-semibold text-mirage">Internal Admin Notes</h2>
            <p class="text-xs text-mirage/65">Private to administrators. Never visible to visitors.</p>

            <form method="POST" action="{{ route('admin.conversations.notes', $conversation) }}" class="space-y-3">
                @csrf
                <textarea name="body" rows="3" required placeholder="Add an internal note…" class="block w-full rounded-lg border border-wild-border px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none"></textarea>
                <button type="submit" class="w-full rounded-lg bg-mirage px-4 py-2 text-sm font-semibold text-white hover:bg-mirage-light">
                    Save Note
                </button>
            </form>

            <div class="space-y-3 pt-3 border-t border-wild-sand">
                @forelse ($conversation->adminNotes as $note)
                    <div class="rounded-lg bg-wild-sand/60 p-3 text-xs text-mirage">
                        <p>{{ $note->body }}</p>
                        <p class="mt-1 text-mirage/60">{{ $note->admin?->name ?? 'Admin' }} · {{ $note->created_at?->format('Y-m-d H:i') }} UTC</p>
                    </div>
                @empty
                    <p class="text-xs text-mirage/60">No internal notes yet.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
