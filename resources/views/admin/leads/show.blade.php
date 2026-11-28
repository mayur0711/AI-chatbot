@extends('admin.layouts.app')

@section('title', $lead->name)

@section('breadcrumbs')
    <a href="{{ route('admin.overview') }}" class="hover:text-mirage">Overview</a>
    <span class="text-mirage/35">/</span>
    <a href="{{ route('admin.leads') }}" class="hover:text-mirage">Leads</a>
    <span class="text-mirage/35">/</span>
    <span class="font-medium text-mirage">{{ $lead->name }}</span>
@endsection

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-mirage">{{ $lead->name }}</h1>
            <p class="mt-1 text-sm text-mirage/70">{{ $lead->email }} @if ($lead->phone) · {{ $lead->phone }} @endif</p>
        </div>
        <a href="{{ route('admin.leads') }}" class="inline-flex items-center rounded-lg border border-wild-border bg-white px-3.5 py-2 text-sm font-medium text-mirage hover:bg-wild-sand">
            Back to Leads
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 bg-white rounded-xl border border-wild-border p-6 space-y-5">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Interested Service</dt>
                    <dd class="mt-1 font-medium text-mirage">{{ $lead->interested_service }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Business / Website</dt>
                    <dd class="mt-1 text-mirage">{{ $lead->business_name ?? '—' }} @if ($lead->website_url) · {{ $lead->website_url }} @endif</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Budget Range</dt>
                    <dd class="mt-1 text-mirage">{{ $lead->budget_range ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Expected Timeline</dt>
                    <dd class="mt-1 text-mirage">{{ $lead->expected_timeline ?? '—' }}</dd>
                </div>
            </dl>

            <div class="pt-4 border-t border-wild-sand">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-mirage/60 mb-2">Project Requirements</h2>
                <p class="whitespace-pre-wrap text-sm leading-relaxed text-mirage">{{ $lead->requirements }}</p>
            </div>

            <div class="pt-4 border-t border-wild-sand text-xs text-mirage/70 space-y-1">
                <p><strong>Consent:</strong> {{ $lead->consent_accepted ? 'Accepted' : 'Not accepted' }} ({{ $lead->consent_version }}) · {{ $lead->consented_at?->format('Y-m-d H:i:s') }} UTC</p>
                <p class="italic">{{ $lead->consent_text }}</p>
                @if ($lead->conversation)
                    <p class="pt-1">
                        Linked Conversation:
                        <a href="{{ route('admin.conversations.show', $lead->conversation) }}" class="font-mono text-blaze-dark underline">
                            {{ $lead->conversation->public_id }}
                        </a>
                    </p>
                @endif
            </div>
        </div>

        <div class="space-y-4">
            <div class="bg-white rounded-xl border border-wild-border p-5 space-y-3">
                @php
                    $tier = $lead->qualification_tier ?? 'general';
                    $tierClasses = match ($tier) {
                        'hot' => 'border-red-300 bg-red-50 text-red-800',
                        'warm' => 'border-amber-300 bg-amber-50 text-amber-800',
                        default => 'border-wild-border bg-wild-sand text-mirage/80',
                    };
                @endphp
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-mirage">Qualification Score</h2>
                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $tierClasses }}">
                        {{ ucfirst($tier) }} · {{ $lead->qualification_score ?? 0 }}/100
                    </span>
                </div>
                @if (! empty($lead->qualification_reasons))
                    <ul class="space-y-1 text-xs text-mirage/75 list-disc list-inside">
                        @foreach ($lead->qualification_reasons as $reason)
                            <li>{{ $reason }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-xs text-mirage/60">No qualification signals recorded.</p>
                @endif
            </div>

            <div class="bg-white rounded-xl border border-wild-border p-5 space-y-3">
                <h2 class="text-sm font-semibold text-mirage">Lead Status</h2>
                <form method="POST" action="{{ route('admin.leads.status', $lead) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="block w-full rounded-lg border border-wild-border bg-white px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none">
                        @foreach ($statuses as $key => $label)
                            <option value="{{ $key }}" @selected($lead->status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="w-full rounded-lg bg-blaze px-4 py-2 text-sm font-semibold text-mirage hover:bg-blaze-dark hover:text-white">
                        Update Status
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-xl border border-wild-border p-5 space-y-3">
                <h2 class="text-sm font-semibold text-mirage">Internal Notes</h2>
                <form method="POST" action="{{ route('admin.leads.notes', $lead) }}" class="space-y-2.5">
                    @csrf
                    <textarea name="body" rows="3" required placeholder="Add follow-up note…" class="block w-full rounded-lg border border-wild-border px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none"></textarea>
                    <button type="submit" class="w-full rounded-lg bg-mirage px-4 py-2 text-sm font-semibold text-white hover:bg-mirage-light">
                        Save Note
                    </button>
                </form>
                <div class="space-y-2 pt-2 border-t border-wild-sand">
                    @forelse ($lead->adminNotes as $note)
                        <div class="rounded-lg bg-wild-sand/60 p-3 text-xs text-mirage">
                            <p>{{ $note->body }}</p>
                            <p class="mt-1 text-mirage/60">{{ $note->admin?->name ?? 'Admin' }} · {{ $note->created_at?->format('Y-m-d H:i') }} UTC</p>
                        </div>
                    @empty
                        <p class="text-xs text-mirage/60">No notes yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
