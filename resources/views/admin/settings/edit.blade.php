@extends('admin.layouts.app')

@section('title', 'Chatbot Settings')

@section('breadcrumbs')
    <a href="{{ route('admin.overview') }}" class="hover:text-mirage">Overview</a>
    <span class="text-mirage/35">/</span>
    <span class="font-medium text-mirage">Chatbot Settings</span>
@endsection

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-mirage">Chatbot Settings &amp; Widget Embed</h1>
            <p class="mt-1 text-sm text-mirage/75">Customize widget appearance, welcome copy, suggested prompts, and embed code.</p>
        </div>
        <a href="{{ route('widget.demo') }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-lg bg-blaze px-3.5 py-2 text-sm font-semibold text-mirage hover:bg-blaze-dark hover:text-white transition-colors">
            Open Live Widget Preview
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <form method="POST" action="{{ route('admin.settings.update') }}" class="lg:col-span-2 bg-white rounded-xl border border-wild-border p-6 space-y-5">
            @csrf
            @method('PATCH')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="subtitle" class="block text-sm font-medium text-mirage mb-1">Header Subtitle</label>
                    <input id="subtitle" name="subtitle" type="text" value="{{ old('subtitle', $setting?->subtitle) }}" class="block w-full rounded-lg border border-wild-border px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none">
                </div>
                <div>
                    <label for="position" class="block text-sm font-medium text-mirage mb-1">Launcher Position</label>
                    <select id="position" name="position" class="block w-full rounded-lg border border-wild-border bg-white px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none">
                        <option value="bottom-right" @selected(old('position', $setting?->position) === 'bottom-right')>Bottom Right</option>
                        <option value="bottom-left" @selected(old('position', $setting?->position) === 'bottom-left')>Bottom Left</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="welcome_message" class="block text-sm font-medium text-mirage mb-1">Welcome Message</label>
                <textarea id="welcome_message" name="welcome_message" rows="3" required class="block w-full rounded-lg border border-wild-border px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none">{{ old('welcome_message', $setting?->welcome_message) }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="primary_color" class="block text-sm font-medium text-mirage mb-1">Primary Color (Hex)</label>
                    <input id="primary_color" name="primary_color" type="text" required value="{{ old('primary_color', $setting?->primary_color ?? '#16232A') }}" class="block w-full rounded-lg border border-wild-border px-3 py-2 text-sm font-mono text-mirage focus:border-blaze focus:outline-none">
                </div>
                <div>
                    <label for="secondary_color" class="block text-sm font-medium text-mirage mb-1">Accent Color (Hex)</label>
                    <input id="secondary_color" name="secondary_color" type="text" required value="{{ old('secondary_color', $setting?->secondary_color ?? '#FF5B04') }}" class="block w-full rounded-lg border border-wild-border px-3 py-2 text-sm font-mono text-mirage focus:border-blaze focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="suggested_prompts_text" class="block text-sm font-medium text-mirage mb-1">Suggested Prompts (one per line)</label>
                    <textarea id="suggested_prompts_text" name="suggested_prompts_text" rows="4" class="block w-full rounded-lg border border-wild-border px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none">{{ old('suggested_prompts_text', implode("\n", $setting?->suggested_prompts ?? [])) }}</textarea>
                </div>
                <div>
                    <label for="allowed_domains_text" class="block text-sm font-medium text-mirage mb-1">Allowed Website Origins (one per line)</label>
                    <textarea id="allowed_domains_text" name="allowed_domains_text" rows="4" class="block w-full rounded-lg border border-wild-border px-3 py-2 text-sm font-mono text-mirage focus:border-blaze focus:outline-none">{{ old('allowed_domains_text', implode("\n", $setting?->allowed_domains ?? [])) }}</textarea>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="official_contact_url" class="block text-sm font-medium text-mirage mb-1">Official Contact URL</label>
                    <input id="official_contact_url" name="official_contact_url" type="url" value="{{ old('official_contact_url', $setting?->official_contact_url) }}" class="block w-full rounded-lg border border-wild-border px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="max_context_messages" class="block text-sm font-medium text-mirage mb-1">Max Context</label>
                        <input id="max_context_messages" name="max_context_messages" type="number" min="2" max="30" required value="{{ old('max_context_messages', $setting?->max_context_messages ?? 12) }}" class="block w-full rounded-lg border border-wild-border px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none">
                    </div>
                    <div>
                        <label for="max_output_tokens" class="block text-sm font-medium text-mirage mb-1">Max Tokens</label>
                        <input id="max_output_tokens" name="max_output_tokens" type="number" min="100" max="2000" required value="{{ old('max_output_tokens', $setting?->max_output_tokens ?? 800) }}" class="block w-full rounded-lg border border-wild-border px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none">
                    </div>
                </div>
            </div>

            <button type="submit" class="rounded-lg bg-mirage px-5 py-2.5 text-sm font-semibold text-white hover:bg-mirage-light focus:outline-none focus:ring-2 focus:ring-blaze">
                Save Settings
            </button>
        </form>

        <div class="bg-white rounded-xl border border-wild-border p-6 space-y-4">
            <h2 class="text-base font-semibold text-mirage">Website Embed Snippet</h2>
            <p class="text-xs text-mirage/70">Add this single async script tag before <code class="font-mono">&lt;/body&gt;</code> on the custom PHP website. Only the public chatbot ID is included—no secrets.</p>
            <pre class="rounded-lg bg-mirage text-wild-sand p-3.5 text-xs font-mono overflow-x-auto">&lt;script src="https://chatwidget.thevisiontech.com/widget.js" data-chatbot-id="{{ $chatbot->public_id }}" async&gt;&lt;/script&gt;</pre>
            <p class="text-xs text-mirage/65">Public Chatbot ID: <code class="font-mono font-semibold text-mirage">{{ $chatbot->public_id }}</code></p>
        </div>
    </div>
@endsection
