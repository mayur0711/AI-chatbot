@extends('admin.layouts.app')

@section('title', 'Chatbot Settings')

@section('breadcrumbs')
    <a href="{{ route('admin.overview') }}" class="hover:text-mirage">Overview</a>
    <span class="text-mirage/35">/</span>
    <span class="font-medium text-mirage">Chatbot Settings</span>
@endsection

@section('content')
    <div
        x-data="{
            showPreview: true,
            subtitle: @js(old('subtitle', $setting?->subtitle ?? 'Customer Support & Project Enquiries')),
            position: @js(old('position', $setting?->position ?? 'bottom-right')),
            welcomeMessage: @js(old('welcome_message', $setting?->welcome_message ?? '')),
            primaryColor: @js(old('primary_color', $setting?->primary_color ?? '#16232A')),
            secondaryColor: @js(old('secondary_color', $setting?->secondary_color ?? '#FF5B04')),
            proactiveEnabled: @js((bool) old('proactive_enabled', $setting?->proactive_enabled ?? false)),
            proactiveMessage: @js(old('proactive_message', $setting?->proactive_message ?? 'Need help with Shopify or digital growth? Ask us!')),
            promptsText: @js(old('suggested_prompts_text', implode("\n", $setting?->suggested_prompts ?? []))),
            pageRules: @js(collect($setting?->page_rules ?? [])->map(fn ($r) => [
                'path_pattern' => $r['path_pattern'] ?? '',
                'welcome_message' => $r['welcome_message'] ?? '',
                'proactive_message' => $r['proactive_message'] ?? '',
                'suggested_prompts_text' => implode("\n", $r['suggested_prompts'] ?? []),
            ])->values()),
            addPageRule() {
                if (this.pageRules.length < 15) {
                    this.pageRules.push({ path_pattern: '', welcome_message: '', proactive_message: '', suggested_prompts_text: '' });
                }
            },
            removePageRule(idx) {
                this.pageRules.splice(idx, 1);
            },
            get prompts() {
                return this.promptsText.split(/\r?\n/).map(s => s.trim()).filter(Boolean).slice(0, 4);
            },
            resetBrandColors() {
                this.primaryColor = '#16232A';
                this.secondaryColor = '#FF5B04';
            }
        }"
    >
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-mirage">Chatbot Settings &amp; Widget Embed</h1>
                <p class="mt-1 text-sm text-mirage/75">Customize widget appearance, welcome copy, suggested prompts, and embed code.</p>
            </div>
            <div class="flex items-center gap-2.5">
                <button
                    type="button"
                    @click="showPreview = !showPreview"
                    :aria-pressed="showPreview.toString()"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-wild-border bg-white px-3.5 py-2 text-sm font-medium text-mirage hover:bg-wild-sand focus:outline-none focus:ring-2 focus:ring-blaze/25 transition-colors"
                >
                    <svg class="h-4 w-4 text-blaze" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span x-text="showPreview ? 'Hide Preview' : 'Show Preview'"></span>
                </button>
                <a href="{{ route('widget.demo') }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-lg bg-blaze px-3.5 py-2 text-sm font-semibold text-mirage hover:bg-blaze-dark hover:text-white transition-colors">
                    Open Full Demo
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <form method="POST" action="{{ route('admin.settings.update') }}" class="lg:col-span-2 bg-white rounded-xl border border-wild-border p-6 space-y-5 shadow-2xs">
                @csrf
                @method('PATCH')

                @if ($errors->any())
                    <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-950" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="subtitle" class="block text-sm font-medium text-mirage mb-1.5">Header Subtitle</label>
                        <input id="subtitle" name="subtitle" type="text" x-model="subtitle" value="{{ old('subtitle', $setting?->subtitle) }}" class="block w-full rounded-lg border border-wild-border px-3.5 py-2 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                    </div>
                    <div>
                        <label for="position" class="block text-sm font-medium text-mirage mb-1.5">Launcher Position</label>
                        <select id="position" name="position" x-model="position" class="block w-full rounded-lg border border-wild-border bg-white px-3.5 py-2 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                            <option value="bottom-right" @selected(old('position', $setting?->position) === 'bottom-right')>Bottom Right</option>
                            <option value="bottom-left" @selected(old('position', $setting?->position) === 'bottom-left')>Bottom Left</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="welcome_message" class="block text-sm font-medium text-mirage mb-1.5">Welcome Message</label>
                    <textarea id="welcome_message" name="welcome_message" rows="3" required x-model="welcomeMessage" class="block w-full rounded-lg border border-wild-border px-3.5 py-2 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">{{ old('welcome_message', $setting?->welcome_message) }}</textarea>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-medium text-mirage">Widget Colors</span>
                        <button
                            type="button"
                            @click="resetBrandColors()"
                            class="inline-flex items-center gap-1.5 rounded-md border border-wild-border bg-wild-sand px-2.5 py-1 text-xs font-medium text-mirage hover:bg-wild-border/50 focus:outline-none focus:ring-2 focus:ring-blaze/40 transition-colors"
                        >
                            <span class="inline-flex items-center gap-1" aria-hidden="true">
                                <span class="h-2.5 w-2.5 rounded-full bg-mirage border border-black/10"></span>
                                <span class="h-2.5 w-2.5 rounded-full bg-blaze border border-black/10"></span>
                            </span>
                            <span>Reset to Brand Colors</span>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="primary_color" class="block text-xs font-medium text-mirage/80 mb-1.5">Primary Color (Hex)</label>
                            <div class="flex items-center gap-2">
                                <input type="color" x-model="primaryColor" aria-label="Pick primary color" class="h-9.5 w-10 shrink-0 cursor-pointer rounded-lg border border-wild-border bg-white p-0.5">
                                <input id="primary_color" name="primary_color" type="text" required x-model="primaryColor" value="{{ old('primary_color', $setting?->primary_color ?? '#16232A') }}" class="block w-full rounded-lg border border-wild-border px-3.5 py-2 text-sm font-mono text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                            </div>
                        </div>
                        <div>
                            <label for="secondary_color" class="block text-xs font-medium text-mirage/80 mb-1.5">Accent Color (Hex)</label>
                            <div class="flex items-center gap-2">
                                <input type="color" x-model="secondaryColor" aria-label="Pick accent color" class="h-9.5 w-10 shrink-0 cursor-pointer rounded-lg border border-wild-border bg-white p-0.5">
                                <input id="secondary_color" name="secondary_color" type="text" required x-model="secondaryColor" value="{{ old('secondary_color', $setting?->secondary_color ?? '#FF5B04') }}" class="block w-full rounded-lg border border-wild-border px-3.5 py-2 text-sm font-mono text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="suggested_prompts_text" class="block text-sm font-medium text-mirage mb-1.5">Suggested Prompts (one per line)</label>
                        <textarea id="suggested_prompts_text" name="suggested_prompts_text" rows="4" x-model="promptsText" class="block w-full rounded-lg border border-wild-border px-3.5 py-2 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">{{ old('suggested_prompts_text', implode("\n", $setting?->suggested_prompts ?? [])) }}</textarea>
                    </div>
                    <div>
                        <label for="allowed_domains_text" class="block text-sm font-medium text-mirage mb-1.5">Allowed Website Origins (one per line)</label>
                        <textarea id="allowed_domains_text" name="allowed_domains_text" rows="4" class="block w-full rounded-lg border border-wild-border px-3.5 py-2 text-sm font-mono text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">{{ old('allowed_domains_text', implode("\n", $setting?->allowed_domains ?? [])) }}</textarea>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="official_contact_url" class="block text-sm font-medium text-mirage mb-1.5">Official Contact URL</label>
                        <input id="official_contact_url" name="official_contact_url" type="url" value="{{ old('official_contact_url', $setting?->official_contact_url) }}" class="block w-full rounded-lg border border-wild-border px-3.5 py-2 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="max_context_messages" class="block text-sm font-medium text-mirage mb-1.5">Max Context</label>
                            <input id="max_context_messages" name="max_context_messages" type="number" min="2" max="30" required value="{{ old('max_context_messages', $setting?->max_context_messages ?? 12) }}" class="block w-full rounded-lg border border-wild-border px-3.5 py-2 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                        </div>
                        <div>
                            <label for="max_output_tokens" class="block text-sm font-medium text-mirage mb-1.5">Max Tokens</label>
                            <input id="max_output_tokens" name="max_output_tokens" type="number" min="100" max="2000" required value="{{ old('max_output_tokens', $setting?->max_output_tokens ?? 800) }}" class="block w-full rounded-lg border border-wild-border px-3.5 py-2 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-wild-border bg-wild-sand/50 p-4 space-y-3.5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-medium text-mirage">Proactive Greeting &amp; Smart Trigger</h3>
                            <p class="text-xs text-mirage/65">Automatically show a friendly teaser bubble above the launcher.</p>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-mirage cursor-pointer select-none">
                            <input type="checkbox" name="proactive_enabled" value="1" x-model="proactiveEnabled" class="h-4 w-4 rounded border-wild-border text-blaze focus:ring-blaze">
                            <span>Enabled</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3" x-show="proactiveEnabled">
                        <div class="sm:col-span-2">
                            <label for="proactive_message" class="block text-xs font-medium text-mirage/80 mb-1">Teaser Message</label>
                            <input id="proactive_message" name="proactive_message" type="text" maxlength="240" x-model="proactiveMessage" value="{{ old('proactive_message', $setting?->proactive_message) }}" placeholder="Need help with Shopify or digital growth? Ask us!" class="block w-full rounded-lg border border-wild-border bg-white px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                        </div>
                        <div>
                            <label for="proactive_delay_seconds" class="block text-xs font-medium text-mirage/80 mb-1">Delay (sec)</label>
                            <input id="proactive_delay_seconds" name="proactive_delay_seconds" type="number" min="0" max="120" value="{{ old('proactive_delay_seconds', $setting?->proactive_delay_seconds ?? 8) }}" class="block w-full rounded-lg border border-wild-border bg-white px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                        </div>
                        <div>
                            <label for="proactive_scroll_percent" class="block text-xs font-medium text-mirage/80 mb-1">Scroll % (0 = off)</label>
                            <input id="proactive_scroll_percent" name="proactive_scroll_percent" type="number" min="0" max="90" value="{{ old('proactive_scroll_percent', $setting?->proactive_scroll_percent ?? 0) }}" class="block w-full rounded-lg border border-wild-border bg-white px-3 py-2 text-sm text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-wild-border bg-wild-sand/50 p-4 space-y-3.5">
                    <input type="hidden" name="page_rules_present" value="1">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-medium text-mirage">Per-Page Widget Rules</h3>
                            <p class="text-xs text-mirage/65">Override welcome message, teaser, or prompts for specific URL paths (supports wildcards like <code class="font-mono text-mirage">/shopify*</code>).</p>
                        </div>
                        <button
                            type="button"
                            @click="addPageRule()"
                            class="inline-flex items-center rounded-lg border border-wild-border bg-white px-2.5 py-1.5 text-xs font-medium text-mirage hover:bg-wild-sand focus:outline-none focus:ring-2 focus:ring-blaze/25 shrink-0"
                        >
                            + Add Rule
                        </button>
                    </div>

                    <div class="space-y-3" x-show="pageRules.length > 0">
                        <template x-for="(rule, index) in pageRules" :key="index">
                            <div class="rounded-lg border border-wild-border bg-white p-3.5 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex-1">
                                        <label class="block text-xs font-medium text-mirage/80 mb-1">URL Path Pattern</label>
                                        <input type="text" :name="`page_rules[${index}][path_pattern]`" x-model="rule.path_pattern" placeholder="/shopify*" class="block w-full rounded-lg border border-wild-border px-3 py-1.5 text-xs font-mono text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                                    </div>
                                    <button type="button" @click="removePageRule(index)" class="mt-5 rounded-md px-2 py-1 text-xs font-medium text-red-700 hover:bg-red-50">
                                        Remove
                                    </button>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-medium text-mirage/80 mb-1">Override Welcome Message</label>
                                        <input type="text" :name="`page_rules[${index}][welcome_message]`" x-model="rule.welcome_message" placeholder="Optional page-specific welcome" class="block w-full rounded-lg border border-wild-border px-3 py-1.5 text-xs text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-mirage/80 mb-1">Override Teaser Message</label>
                                        <input type="text" :name="`page_rules[${index}][proactive_message]`" x-model="rule.proactive_message" placeholder="Optional page-specific teaser" class="block w-full rounded-lg border border-wild-border px-3 py-1.5 text-xs text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-mirage/80 mb-1">Override Suggested Prompts (one per line)</label>
                                    <textarea rows="2" :name="`page_rules[${index}][suggested_prompts_text]`" x-model="rule.suggested_prompts_text" placeholder="How much does a Shopify store cost?" class="block w-full rounded-lg border border-wild-border px-3 py-1.5 text-xs text-mirage focus:border-blaze focus:outline-none focus:ring-2 focus:ring-blaze/25"></textarea>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="pt-1">
                    <button type="submit" class="rounded-lg bg-mirage px-5 py-2.5 text-sm font-semibold text-white hover:bg-mirage-light focus:outline-none focus:ring-2 focus:ring-blaze focus:ring-offset-2 transition-colors">
                        Save Settings
                    </button>
                </div>
            </form>

            <div class="space-y-6">
                <div x-show="showPreview" class="bg-white rounded-xl border border-wild-border p-5 space-y-4 shadow-2xs">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-mirage">Live Widget Preview</h2>
                        <span class="rounded-full bg-wild-sand px-2.5 py-0.5 text-[11px] font-medium text-mirage/75" x-text="position === 'bottom-left' ? 'Bottom Left' : 'Bottom Right'"></span>
                    </div>

                    <div class="rounded-xl border border-wild-border overflow-hidden bg-wild-sand/60 shadow-sm">
                        <div class="px-4 py-3 text-white flex items-center gap-2.5" :style="`background-color: ${primaryColor || '#16232A'}; border-bottom: 2px solid ${secondaryColor || '#FF5B04'};`">
                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-xs font-bold text-white" :style="`background-color: ${secondaryColor || '#FF5B04'};`">VT</span>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold leading-tight truncate">The Vision Tech Assistant</p>
                                <p class="text-[11px] text-white/80 truncate" x-text="subtitle || 'Customer Support & Project Enquiries'"></p>
                            </div>
                        </div>

                        <div class="p-3.5 space-y-3">
                            <div class="rounded-xl rounded-tl-sm border border-wild-border bg-white px-3 py-2.5 text-xs leading-relaxed text-mirage shadow-2xs" x-text="welcomeMessage || 'Hi! How can I help you today?'"></div>

                            <div class="flex flex-wrap gap-1.5" x-show="prompts.length > 0">
                                <template x-for="(prompt, idx) in prompts" :key="idx">
                                    <span class="inline-block rounded-full border border-wild-border bg-white px-2.5 py-1 text-[11px] font-medium text-mirage/85" x-text="prompt"></span>
                                </template>
                            </div>
                        </div>

                        <div class="border-t border-wild-border bg-white px-3 py-2 flex items-center gap-2">
                            <div class="flex-1 rounded-lg border border-wild-border bg-wild-sand/50 px-2.5 py-1.5 text-[11px] text-mirage/45">
                                Ask about Shopify, services, or projects...
                            </div>
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-white" :style="`background-color: ${secondaryColor || '#FF5B04'};`" aria-hidden="true">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/>
                                </svg>
                            </span>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div x-show="proactiveEnabled" class="flex" :class="position === 'bottom-left' ? 'justify-start' : 'justify-end'">
                            <div class="max-w-[230px] rounded-xl border border-wild-border bg-white px-3 py-2 text-xs font-medium text-mirage shadow-sm" x-text="proactiveMessage || 'Need help with Shopify or digital growth? Ask us!'"></div>
                        </div>
                        <div class="flex items-center" :class="position === 'bottom-left' ? 'justify-start' : 'justify-end'">
                            <span class="inline-flex items-center gap-2 rounded-full px-3.5 py-2 text-xs font-semibold text-white shadow-sm" :style="`background-color: ${primaryColor || '#16232A'};`">
                                <span class="h-2 w-2 rounded-full" :style="`background-color: ${secondaryColor || '#FF5B04'};`"></span>
                                <span>Chat with us</span>
                            </span>
                        </div>
                    </div>
                </div>

                <div
                    class="bg-white rounded-xl border border-wild-border p-6 space-y-4 shadow-2xs"
                    x-data="{
                        copied: false,
                        snippet: '<script src=&quot;https://chatwidget.thevisiontech.com/widget.js&quot; data-chatbot-id=&quot;{{ $chatbot->public_id }}&quot; async><\/script>',
                        copy() {
                            navigator.clipboard?.writeText(this.snippet);
                            this.copied = true;
                            setTimeout(() => this.copied = false, 2000);
                        }
                    }"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-mirage">Website Embed Snippet</h2>
                        <button
                            type="button"
                            @click="copy()"
                            class="inline-flex items-center rounded-md border border-wild-border bg-wild-sand px-2.5 py-1 text-xs font-medium text-mirage hover:bg-wild-border/50 focus:outline-none focus:ring-2 focus:ring-blaze/40 transition-colors"
                        >
                            <span x-show="!copied">Copy</span>
                            <span x-show="copied" x-cloak class="text-blaze-dark font-semibold">Copied</span>
                        </button>
                    </div>
                    <p class="text-xs leading-relaxed text-mirage/70">Add this single async script tag before <code class="font-mono text-mirage">&lt;/body&gt;</code> on the custom PHP website. Only the public chatbot ID is included—no secrets.</p>
                    <pre class="rounded-lg bg-mirage text-wild-sand p-3.5 text-xs font-mono overflow-x-auto select-all">&lt;script src="https://chatwidget.thevisiontech.com/widget.js" data-chatbot-id="{{ $chatbot->public_id }}" async&gt;&lt;/script&gt;</pre>
                    <p class="text-xs text-mirage/65">Public Chatbot ID: <code class="font-mono font-semibold text-mirage">{{ $chatbot->public_id }}</code></p>
                </div>
            </div>
        </div>
    </div>
@endsection
