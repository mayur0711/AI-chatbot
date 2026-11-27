<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Conversation;
use App\Services\ConversationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ConversationsController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Conversation::class);

        $query = Conversation::query()
            ->with(['chatbot:id,name'])
            ->withCount('messages')
            ->latest('last_message_at');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        return view('admin.conversations.index', [
            'conversations' => $query->paginate(20)->withQueryString(),
            'statusFilter' => (string) $request->string('status'),
        ]);
    }

    public function show(Conversation $conversation): View
    {
        Gate::authorize('view', $conversation);

        $conversation->load([
            'chatbot:id,name',
            'messages' => fn ($q) => $q->orderBy('id'),
            'adminNotes' => fn ($q) => $q->with('admin:id,name')->latest('id'),
            'leads',
        ]);

        return view('admin.conversations.show', [
            'conversation' => $conversation,
        ]);
    }

    public function addNote(Request $request, Conversation $conversation, ConversationService $service): RedirectResponse
    {
        Gate::authorize('addNote', $conversation);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        /** @var Admin $actor */
        $actor = Auth::guard('admin')->user();
        $service->addAdminNote($conversation, $actor, $validated['body']);

        return redirect()->route('admin.conversations.show', $conversation)
            ->with('status', 'Internal note saved.');
    }
}
