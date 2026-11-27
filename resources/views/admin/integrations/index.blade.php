@extends('admin.layouts.app')

@section('title', 'Integrations')

@section('breadcrumbs')
    <a href="{{ route('admin.overview') }}" class="hover:text-mirage">Overview</a>
    <span class="text-mirage/35">/</span>
    <span class="font-medium text-mirage">Integrations</span>
@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-mirage">OpenAI &amp; RAG Integrations</h1>
        <p class="mt-1 text-sm text-mirage/75">Server-side OpenAI Responses API, File Search, and Vector Store status. API keys are never exposed in browser code.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-wild-border p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-mirage/60">OpenAI API Key</p>
            <p class="mt-2 text-base font-semibold {{ $apiKeyConfigured ? 'text-emerald-800' : 'text-amber-800' }}">
                {{ $apiKeyConfigured ? 'Configured (Server-side)' : 'Not configured' }}
            </p>
            <p class="mt-1 text-xs text-mirage/65">Managed via server .env</p>
        </div>

        <div class="bg-white rounded-xl border border-wild-border p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Model</p>
            <p class="mt-2 text-base font-semibold font-mono text-mirage">{{ $model }}</p>
            <p class="mt-1 text-xs text-mirage/65">Responses API</p>
        </div>

        <div class="bg-white rounded-xl border border-wild-border p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-mirage/60">Max Output Tokens</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-mirage">{{ $maxOutputTokens }}</p>
            <p class="mt-1 text-xs text-mirage/65">Per assistant reply</p>
        </div>

        <div class="bg-white rounded-xl border border-wild-border p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-mirage/60">File Search Limit</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-mirage">{{ $maxFileSearchResults }}</p>
            <p class="mt-1 text-xs text-mirage/65">Max retrieved chunks</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <div class="bg-white rounded-xl border border-wild-border overflow-hidden">
            <div class="px-5 py-3.5 border-b border-wild-border bg-wild-sand/60">
                <h2 class="text-sm font-semibold text-mirage">Vector Store Sync Status</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-wild-border text-sm">
                    <thead class="bg-wild-sand/40 text-left text-xs font-semibold uppercase tracking-wider text-mirage/70">
                        <tr>
                            <th class="px-5 py-3">Knowledge Source</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Synced (UTC)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-wild-sand bg-white">
                        @forelse ($assignments as $assignment)
                            <tr>
                                <td class="px-5 py-3 text-mirage">{{ $assignment->knowledgeSource?->title ?? 'Removed Source' }}</td>
                                <td class="px-5 py-3 text-xs font-medium text-mirage/80">{{ ucfirst($assignment->status) }}</td>
                                <td class="px-5 py-3 text-xs text-mirage/65 tabular-nums">{{ $assignment->last_synced_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-8 text-center text-sm text-mirage/65">No Vector Store syncs recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-wild-border overflow-hidden">
            <div class="px-5 py-3.5 border-b border-wild-border bg-wild-sand/60 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-mirage">Active System Prompt</h2>
                @if ($activePrompt)
                    <span class="text-xs font-mono text-mirage/70">v{{ $activePrompt->version }}</span>
                @endif
            </div>
            <div class="p-5">
                @if ($activePrompt)
                    <pre class="whitespace-pre-wrap font-sans text-xs leading-relaxed text-mirage/85">{{ $activePrompt->system_prompt }}</pre>
                @else
                    <p class="text-sm text-mirage/65">No versioned prompt active.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
