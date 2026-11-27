<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use App\Models\KnowledgePromptVersion;
use App\Models\KnowledgeStoreAssignment;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class IntegrationsController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-integrations');

        $chatbot = Chatbot::query()->where('is_default', true)->first()
            ?? Chatbot::query()->first();

        $assignments = KnowledgeStoreAssignment::query()
            ->with('knowledgeSource:id,title,status')
            ->latest('updated_at')
            ->limit(25)
            ->get();

        $activePrompt = $chatbot
            ? KnowledgePromptVersion::query()
                ->where('chatbot_id', $chatbot->id)
                ->where('is_active', true)
                ->latest('version')
                ->first()
            : null;

        return view('admin.integrations.index', [
            'apiKeyConfigured' => filled(config('services.openai.api_key')),
            'model' => config('services.openai.model'),
            'maxOutputTokens' => config('services.openai.max_output_tokens'),
            'maxFileSearchResults' => config('services.openai.file_search_max_results'),
            'assignments' => $assignments,
            'activePrompt' => $activePrompt,
        ]);
    }
}
