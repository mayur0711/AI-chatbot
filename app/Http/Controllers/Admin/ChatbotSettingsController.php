<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateChatbotSettingsRequest;
use App\Models\Admin;
use App\Models\Chatbot;
use App\Services\ChatbotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChatbotSettingsController extends Controller
{
    public function edit(): View
    {
        $chatbot = Chatbot::query()->where('is_default', true)->with('setting')->firstOrFail();
        Gate::authorize('update', $chatbot);

        return view('admin.settings.edit', [
            'chatbot' => $chatbot,
            'setting' => $chatbot->setting,
        ]);
    }

    public function update(UpdateChatbotSettingsRequest $request, ChatbotService $service): RedirectResponse
    {
        $chatbot = Chatbot::query()->where('is_default', true)->firstOrFail();
        Gate::authorize('update', $chatbot);

        $validated = $request->validated();
        $validated['proactive_enabled'] = $request->boolean('proactive_enabled');
        $validated['proactive_delay_seconds'] = (int) ($validated['proactive_delay_seconds'] ?? 8);
        $validated['proactive_scroll_percent'] = (int) ($validated['proactive_scroll_percent'] ?? 0);

        if ($request->has('suggested_prompts_text')) {
            $lines = array_values(array_filter(array_map(
                'trim',
                preg_split('/\r\n|\r|\n/', (string) $request->input('suggested_prompts_text')) ?: []
            )));
            $validated['suggested_prompts'] = array_slice($lines, 0, 6);
        }

        if ($request->has('allowed_domains_text')) {
            $domains = array_values(array_filter(array_map(
                'trim',
                preg_split('/\r\n|\r|\n/', (string) $request->input('allowed_domains_text')) ?: []
            )));
            $validated['allowed_domains'] = array_slice($domains, 0, 20);
        }

        if ($request->has('page_rules_present')) {
            $rawRules = $request->input('page_rules', []);
            $normalizedRules = [];
            if (is_array($rawRules)) {
                foreach (array_slice($rawRules, 0, 15) as $rule) {
                    if (! is_array($rule)) {
                        continue;
                    }
                    $pattern = trim((string) ($rule['path_pattern'] ?? ''));
                    if ($pattern === '') {
                        continue;
                    }
                    if (! str_starts_with($pattern, '/')) {
                        $pattern = '/'.$pattern;
                    }
                    $prompts = array_values(array_filter(array_map(
                        'trim',
                        preg_split('/\r\n|\r|\n/', (string) ($rule['suggested_prompts_text'] ?? '')) ?: []
                    )));
                    $normalizedRules[] = [
                        'path_pattern' => $pattern,
                        'welcome_message' => trim((string) ($rule['welcome_message'] ?? '')) ?: null,
                        'proactive_message' => trim((string) ($rule['proactive_message'] ?? '')) ?: null,
                        'suggested_prompts' => array_slice($prompts, 0, 4),
                    ];
                }
            }
            $validated['page_rules'] = $normalizedRules;
        }

        /** @var Admin $actor */
        $actor = Auth::guard('admin')->user();
        $service->updateSettings($chatbot, $validated, $actor);

        return redirect()->route('admin.settings')
            ->with('status', 'Chatbot settings saved.');
    }
}
