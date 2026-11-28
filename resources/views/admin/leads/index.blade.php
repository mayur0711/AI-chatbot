@extends('admin.layouts.app')

@section('title', 'Leads')

@section('breadcrumbs')
    <a href="{{ route('admin.overview') }}" class="hover:text-mirage">Overview</a>
    <span class="text-mirage/35">/</span>
    <span class="font-medium text-mirage">Leads</span>
@endsection

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-mirage">Project Leads</h1>
            <p class="mt-1 text-sm text-mirage/75">Consent-verified enquiries submitted through the AI assistant.</p>
        </div>

        @can('export', \App\Models\Lead::class)
            <a
                href="{{ route('admin.leads.export', request()->query()) }}"
                class="inline-flex items-center rounded-lg bg-mirage px-3.5 py-2 text-sm font-semibold text-white hover:bg-mirage-light"
            >
                Export CSV
            </a>
        @endcan
    </div>

    <form method="GET" action="{{ route('admin.leads') }}" class="mb-4 bg-white rounded-xl border border-wild-border p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[180px]">
            <label for="q" class="block text-xs font-semibold uppercase tracking-wider text-mirage/65 mb-1">Search</label>
            <input id="q" name="q" type="text" value="{{ $filters['q'] ?? '' }}" placeholder="Name, email, or business…" class="block w-full rounded-lg border border-wild-border px-3 py-1.5 text-sm text-mirage focus:border-blaze focus:outline-none">
        </div>
        <div>
            <label for="status" class="block text-xs font-semibold uppercase tracking-wider text-mirage/65 mb-1">Status</label>
            <select id="status" name="status" class="block rounded-lg border border-wild-border bg-white px-3 py-1.5 text-sm text-mirage focus:border-blaze focus:outline-none">
                <option value="">All statuses</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="tier" class="block text-xs font-semibold uppercase tracking-wider text-mirage/65 mb-1">Tier</label>
            <select id="tier" name="tier" class="block rounded-lg border border-wild-border bg-white px-3 py-1.5 text-sm text-mirage focus:border-blaze focus:outline-none">
                <option value="">All tiers</option>
                @foreach ($tiers ?? ['hot' => 'Hot', 'warm' => 'Warm', 'general' => 'General'] as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['tier'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="service" class="block text-xs font-semibold uppercase tracking-wider text-mirage/65 mb-1">Service</label>
            <input id="service" name="service" type="text" value="{{ $filters['service'] ?? '' }}" placeholder="e.g. Shopify" class="block rounded-lg border border-wild-border px-3 py-1.5 text-sm text-mirage focus:border-blaze focus:outline-none">
        </div>
        <button type="submit" class="rounded-lg bg-blaze px-3.5 py-1.5 text-sm font-semibold text-mirage hover:bg-blaze-dark hover:text-white">
            Filter
        </button>
    </form>

    <div class="bg-white rounded-xl border border-wild-border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-wild-border text-sm">
                <thead class="bg-wild-sand/70 text-left text-xs font-semibold uppercase tracking-wider text-mirage/70">
                    <tr>
                        <th class="px-5 py-3">Visitor</th>
                        <th class="px-5 py-3">Service Interest</th>
                        <th class="px-5 py-3">Score</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Submitted (UTC)</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-wild-sand bg-white">
                    @forelse ($leads as $lead)
                        @php
                            $tier = $lead->qualification_tier ?? 'general';
                            $tierClasses = match ($tier) {
                                'hot' => 'border-red-300 bg-red-50 text-red-800',
                                'warm' => 'border-amber-300 bg-amber-50 text-amber-800',
                                default => 'border-wild-border bg-wild-sand text-mirage/80',
                            };
                        @endphp
                        <tr class="hover:bg-wild-sand/40">
                            <td class="px-5 py-3.5">
                                <div class="font-medium text-mirage">{{ $lead->name }}</div>
                                <div class="text-xs text-mirage/65">{{ $lead->email }} @if ($lead->business_name) · {{ $lead->business_name }} @endif</div>
                            </td>
                            <td class="px-5 py-3.5 text-mirage/85">{{ $lead->interested_service }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $tierClasses }}">
                                    {{ ucfirst($tier) }} · {{ $lead->qualification_score ?? 0 }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center rounded-full border border-wild-border bg-wild-sand px-2.5 py-0.5 text-xs font-medium text-mirage">
                                    {{ $statuses[$lead->status] ?? ucfirst($lead->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-mirage/65 tabular-nums whitespace-nowrap">{{ $lead->created_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('admin.leads.show', $lead) }}" class="rounded-md border border-wild-border bg-white px-2.5 py-1 text-xs font-medium text-mirage hover:bg-wild-sand">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-mirage/65">No project enquiries yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($leads->hasPages())
            <div class="px-5 py-3 border-t border-wild-border">{{ $leads->links() }}</div>
        @endif
    </div>
@endsection
