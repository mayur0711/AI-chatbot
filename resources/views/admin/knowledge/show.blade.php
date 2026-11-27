@extends('admin.layouts.app')

@section('title', $source->title)

@section('breadcrumbs')
    <a href="{{ route('admin.overview') }}" class="hover:text-mirage">Overview</a>
    <span class="text-mirage/35">/</span>
    <a href="{{ route('admin.knowledge') }}" class="hover:text-mirage">Knowledge Base</a>
    <span class="text-mirage/35">/</span>
    <span class="font-medium text-mirage truncate max-w-[200px]">{{ $source->title }}</span>
@endsection

@section('content')
    @php
        $risk = $source->security_flags['risk_level'] ?? 'clean';
        $flags = $source->security_flags['flags'] ?? [];
    @endphp

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-mirage">{{ $source->title }}</h1>
            <p class="mt-1 text-sm text-mirage/70">
                Status: <strong class="text-mirage">{{ str_replace('_', ' ', ucfirst($source->status)) }}</strong>
                @if ($file)
                    · {{ $file->original_filename }} ({{ number_format($file->file_size_bytes / 1024, 1) }} KB)
                @endif
            </p>
        </div>
        <a href="{{ route('admin.knowledge') }}" class="inline-flex items-center rounded-lg border border-wild-border bg-white px-3.5 py-2 text-sm font-medium text-mirage hover:bg-wild-sand">
            Back to Knowledge Base
        </a>
    </div>

    @if ($flags !== [])
        <div class="mb-6 rounded-xl border {{ $risk === 'blocked' ? 'border-red-300 bg-red-50 text-red-950' : 'border-amber-300 bg-amber-50 text-amber-950' }} p-5">
            <h2 class="text-sm font-semibold">
                {{ $risk === 'blocked' ? 'Blocked by Security Screening (Prohibited Secrets Detected)' : 'Manual Review Required (Potential Restricted Content)' }}
            </h2>
            <ul class="mt-2 space-y-1 text-xs">
                @foreach ($flags as $flag)
                    <li>
                        <span class="font-mono font-semibold">{{ $flag['rule'] }}</span>: {{ $flag['excerpt'] }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 bg-white rounded-xl border border-wild-border overflow-hidden">
            <div class="px-5 py-3.5 border-b border-wild-border bg-wild-sand/60 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-mirage">Extracted Text Preview</h2>
                <span class="text-xs text-mirage/60 font-mono">SHA-256: {{ substr((string) $source->checksum, 0, 12) }}…</span>
            </div>
            <div class="p-5">
                @if ($previewText)
                    <pre class="max-h-[520px] overflow-y-auto whitespace-pre-wrap font-sans text-sm leading-relaxed text-mirage/90">{{ $previewText }}</pre>
                @else
                    <p class="text-sm text-mirage/65">No extracted text available for preview.</p>
                @endif
            </div>
        </div>

        <div class="space-y-4">
            <div class="bg-white rounded-xl border border-wild-border p-5 space-y-4">
                <h2 class="text-sm font-semibold text-mirage">Review &amp; Lifecycle</h2>

                @if ($risk !== 'blocked' && in_array($source->status, ['pending_review', 'rejected', 'deactivated'], true))
                    <form method="POST" action="{{ route('admin.knowledge.approve', $source) }}">
                        @csrf
                        <button type="submit" class="w-full rounded-lg bg-blaze px-4 py-2 text-sm font-semibold text-mirage hover:bg-blaze-dark hover:text-white focus:outline-none focus:ring-2 focus:ring-mirage">
                            Approve for Indexing
                        </button>
                    </form>
                @endif

                @if (in_array($source->status, ['approved', 'indexing', 'active'], true))
                    <form method="POST" action="{{ route('admin.knowledge.deactivate', $source) }}">
                        @csrf
                        <button type="submit" class="w-full rounded-lg border border-wild-border bg-white px-4 py-2 text-sm font-medium text-mirage hover:bg-wild-sand">
                            Deactivate Source
                        </button>
                    </form>
                @endif

                <form method="POST" action="{{ route('admin.knowledge.reject', $source) }}" class="space-y-2 pt-3 border-t border-wild-sand">
                    @csrf
                    <label for="rejection_reason" class="block text-xs font-medium text-mirage/80">Rejection reason</label>
                    <input id="rejection_reason" name="rejection_reason" type="text" required placeholder="e.g. Contains internal team details" class="block w-full rounded-lg border border-wild-border px-3 py-1.5 text-sm text-mirage focus:border-blaze focus:outline-none">
                    <button type="submit" class="w-full rounded-lg border border-red-300 bg-red-50 px-4 py-2 text-sm font-medium text-red-900 hover:bg-red-100">
                        Reject &amp; Exclude
                    </button>
                </form>

                @can('delete', $source)
                    <form method="POST" action="{{ route('admin.knowledge.destroy', $source) }}" class="pt-3 border-t border-wild-sand">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full rounded-lg bg-mirage px-4 py-2 text-sm font-medium text-white hover:bg-mirage-light">
                            Delete Source &amp; Files
                        </button>
                    </form>
                @endcan
            </div>
        </div>
    </div>
@endsection
