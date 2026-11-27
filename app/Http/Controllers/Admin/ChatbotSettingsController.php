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

        /** @var Admin $actor */
        $actor = Auth::guard('admin')->user();
        $service->updateSettings($chatbot, $validated, $actor);

        return redirect()->route('admin.settings')
            ->with('status', 'Chatbot settings saved.');
    }
}
