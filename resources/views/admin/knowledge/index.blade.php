@extends('admin.layouts.app')

@section('title', 'Knowledge Base')

@section('breadcrumbs')
    <a href="{{ route('admin.overview') }}" class="hover:text-mirage">Overview</a>
    <span class="text-mirage/35">/</span>
    <span class="font-medium text-mirage">Knowledge Base</span>
@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-mirage">Knowledge Base</h1>
        <p class="mt-1 text-sm text-mirage/75">Upload approved customer-facing documents for extraction, security screening, and manual review.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 space-y-4">
            {{-- Filter bar --}}
            <form method="GET" action="{{ route('admin.knowledge') }}" class="bg-white rounded-xl border border-wild-border p-4 flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[180px]">
                    <label for="q" class="block text-xs font-semibold uppercase tracking-wider text-mirage/65 mb-1">Search</label>
                    <input id="q" name="q" type="text" value="{{ $filters['q'] ?? '' }}" placeholder="Title…" class="block w-full rounded-lg border border-wild-border px-3 py-1.5 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                </div>
                <div>
                    <label for="status" class="block text-xs font-semibold uppercase tracking-wider text-mirage/65 mb-1">Status</label>
                    <select id="status" name="status" class="block rounded-lg border border-wild-border bg-white px-3 py-1.5 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                        <option value="">All statuses</option>
                        @foreach ($statuses as $st)
                            <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ str_replace('_', ' ', ucfirst($st)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter_category" class="block text-xs font-semibold uppercase tracking-wider text-mirage/65 mb-1">Category</label>
                    <select id="filter_category" name="category" class="block rounded-lg border border-wild-border bg-white px-3 py-1.5 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                        <option value="">All categories</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['category'] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-mirage px-3.5 py-1.5 text-sm font-medium text-white hover:bg-mirage-light focus:outline-none focus:ring-2 focus:ring-blaze">
                    Filter
                </button>
            </form>

            {{-- Sources table --}}
            <div class="bg-white rounded-xl border border-wild-border overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-wild-border text-sm">
                        <thead class="bg-wild-sand/70 text-left text-xs font-semibold uppercase tracking-wider text-mirage/70">
                            <tr>
                                <th class="px-5 py-3">Source</th>
                                <th class="px-5 py-3">Category</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Screening</th>
                                <th class="px-5 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-wild-sand bg-white">
                            @forelse ($sources as $source)
                                @php
                                    $risk = $source->security_flags['risk_level'] ?? 'clean';
                                    $statusBadge = match ($source->status) {
                                        'approved', 'active' => 'bg-emerald-50 text-emerald-900 border-emerald-200',
                                        'rejected', 'failed' => 'bg-red-50 text-red-900 border-red-200',
                                        'pending_review' => 'bg-amber-50 text-amber-900 border-amber-200',
                                        default => 'bg-wild-sand text-mirage border-wild-border',
                                    };
                                    $riskBadge = match ($risk) {
                                        'blocked' => 'bg-red-50 text-red-900 border-red-200',
                                        'review_required' => 'bg-amber-50 text-amber-900 border-amber-200',
                                        default => 'bg-emerald-50 text-emerald-900 border-emerald-200',
                                    };
                                @endphp
                                <tr class="hover:bg-wild-sand/40">
                                    <td class="px-5 py-3.5">
                                        <a href="{{ route('admin.knowledge.show', $source) }}" class="font-medium text-mirage hover:text-blaze-dark">
                                            {{ $source->title }}
                                        </a>
                                        <div class="text-xs text-mirage/60">{{ strtoupper($source->type) }} · {{ $source->updated_at->format('Y-m-d H:i') }} UTC</div>
                                    </td>
                                    <td class="px-5 py-3.5 text-mirage/80">{{ $categories[$source->category] ?? ($source->category ?? '—') }}</td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $statusBadge }}">
                                            {{ str_replace('_', ' ', ucfirst($source->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $riskBadge }}">
                                            {{ str_replace('_', ' ', ucfirst($risk)) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <a href="{{ route('admin.knowledge.show', $source) }}" class="rounded-md border border-wild-border bg-white px-2.5 py-1 text-xs font-medium text-mirage hover:bg-wild-sand">
                                            Review
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-10 text-center text-sm text-mirage/65">
                                        No knowledge sources found. Upload an approved document to begin.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($sources->hasPages())
                    <div class="px-5 py-3 border-t border-wild-border">
                        {{ $sources->links() }}
                    </div>
                @endif
            </div>
        </div>

        {{-- Upload card --}}
        <div class="bg-white rounded-xl border border-wild-border p-6">
            <h2 class="text-base font-semibold text-mirage mb-1">Upload Knowledge Document</h2>
            <p class="text-xs text-mirage/70 mb-4">Only customer-facing content. Never upload employee lists, leadership profiles, HR docs, or credentials.</p>

            <form method="POST" action="{{ route('admin.knowledge.store') }}" enctype="multipart/form-data" class="space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
                @csrf
                <div>
                    <label for="title" class="block text-sm font-medium text-mirage mb-1">Document title</label>
                    <input id="title" name="title" type="text" required value="{{ old('title') }}" placeholder="e.g. Shopify Development Services" class="block w-full rounded-lg border border-wild-border px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                </div>
                <div>
                    <label for="category" class="block text-sm font-medium text-mirage mb-1">Category</label>
                    <select id="category" name="category" class="block w-full rounded-lg border border-wild-border bg-white px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="document" class="block text-sm font-medium text-mirage mb-1">File (PDF, DOCX, TXT, MD, HTML)</label>
                    <input id="document" name="document" type="file" required accept=".pdf,.docx,.txt,.md,.markdown,.html,.htm" class="block w-full text-xs text-mirage file:mr-3 file:rounded-md file:border file:border-wild-border file:bg-wild-sand file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-mirage hover:file:bg-wild-border/50">
                    <p class="mt-1 text-xs text-mirage/60">Max 10 MB. Stored in isolated private storage.</p>
                </div>
                <button type="submit" :disabled="submitting" class="w-full rounded-lg bg-mirage px-4 py-2 text-sm font-semibold text-white hover:bg-mirage-light disabled:opacity-60 focus:outline-none focus:ring-2 focus:ring-blaze focus:ring-offset-2">
                    <span x-show="!submitting">Upload &amp; Screen</span>
                    <span x-show="submitting" x-cloak>Uploading…</span>
                </button>
            </form>
        </div>
    </div>
@endsection
