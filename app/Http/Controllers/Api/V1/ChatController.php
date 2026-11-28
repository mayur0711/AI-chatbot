<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeadRequest;
use App\Jobs\SendLeadNotificationJob;
use App\Models\Chatbot;
use App\Models\ChatFeedback;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Visitor;
use App\Services\Chat\ChatOrchestratorService;
use App\Services\Chat\VisitorSessionService;
use App\Services\ConversationService;
use App\Services\LeadService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatController extends Controller
{
    public function start(
        Request $request,
        VisitorSessionService $sessions,
        ConversationService $conversations,
    ): JsonResponse {
        $validated = $request->validate([
            'chatbot_id' => ['required', 'string', 'max:64'],
            'page_url' => ['nullable', 'url:http,https', 'max:512'],
            'visitor_token' => ['nullable', 'string', 'max:128'],
        ]);

        $chatbot = Chatbot::query()
            ->where('public_id', $validated['chatbot_id'])
            ->where('is_active', true)
            ->with('setting')
            ->first();

        if (! $chatbot) {
            return ApiResponse::error('chatbot_not_found', 'Chatbot not found or inactive.', 404);
        }

        $plainToken = null;
        $visitor = null;
        $suppliedToken = $request->header('X-Visitor-Token') ?: ($validated['visitor_token'] ?? '');

        if ($suppliedToken !== '') {
            $visitor = $sessions->resolve($suppliedToken, $chatbot);
        }

        if (! $visitor) {
            $issued = $sessions->issue($chatbot);
            $visitor = $issued['visitor'];
            $plainToken = $issued['plain_token'];
        }

        $conversation = $conversations->startConversation(
            $chatbot,
            $visitor,
            null,
            $validated['page_url'] ?? null,
        );

        return ApiResponse::success([
            'conversation_id' => $conversation->public_id,
            'visitor_token' => $plainToken,
            'expires_at' => $visitor->expires_at?->toIso8601String(),
            'welcome_message' => $chatbot->setting?->welcome_message,
        ], 201);
    }

    public function message(Request $request, ChatOrchestratorService $orchestrator): JsonResponse
    {
        $validated = $request->validate([
            'conversation_id' => ['required', 'string', 'max:64'],
            'message' => ['required', 'string', 'min:1', 'max:2000'],
            'client_message_id' => ['nullable', 'string', 'max:80'],
        ]);

        /** @var Visitor $visitor */
        $visitor = $request->attributes->get('visitor');
        $conversation = $this->resolveOwnedConversation($validated['conversation_id'], $visitor);

        if (! $conversation) {
            return ApiResponse::error('conversation_not_found', 'Conversation not found for this session.', 404);
        }

        if ($conversation->status !== 'open') {
            return ApiResponse::error('conversation_closed', 'This conversation has ended. Please start a new conversation.', 422);
        }

        $chatbot = Chatbot::query()->where('id', $conversation->chatbot_id)->where('is_active', true)->with('setting')->first();
        if (! $chatbot) {
            return ApiResponse::error('chatbot_inactive', 'Chatbot is currently unavailable.', 503);
        }

        $result = $orchestrator->handleVisitorMessage(
            $chatbot,
            $conversation,
            $validated['message'],
            $validated['client_message_id'] ?? null,
        );

        return ApiResponse::success([
            'conversation_id' => $conversation->public_id,
            'duplicate' => $result['duplicate'],
            'visitor_message' => [
                'id' => $result['visitor_message']->id,
                'role' => 'visitor',
                'content' => $result['visitor_message']->content,
                'created_at' => $result['visitor_message']->created_at?->toIso8601String(),
            ],
            'assistant_message' => [
                'id' => $result['assistant_message']->id,
                'role' => 'assistant',
                'content' => $result['assistant_message']->content,
                'status' => $result['assistant_message']->status,
                'actions' => $result['assistant_message']->metadata['actions'] ?? [],
                'quick_replies' => $result['assistant_message']->metadata['quick_replies'] ?? [],
                'created_at' => $result['assistant_message']->created_at?->toIso8601String(),
            ],
        ]);
    }

    public function streamMessage(Request $request, ChatOrchestratorService $orchestrator): StreamedResponse|JsonResponse
    {
        $validated = $request->validate([
            'conversation_id' => ['required', 'string', 'max:64'],
            'message' => ['required', 'string', 'min:1', 'max:2000'],
            'client_message_id' => ['nullable', 'string', 'max:80'],
        ]);

        /** @var Visitor $visitor */
        $visitor = $request->attributes->get('visitor');
        $conversation = $this->resolveOwnedConversation($validated['conversation_id'], $visitor);

        if (! $conversation) {
            return ApiResponse::error('conversation_not_found', 'Conversation not found for this session.', 404);
        }

        if ($conversation->status !== 'open') {
            return ApiResponse::error('conversation_closed', 'This conversation has ended. Please start a new conversation.', 422);
        }

        $chatbot = Chatbot::query()->where('id', $conversation->chatbot_id)->where('is_active', true)->with('setting')->first();
        if (! $chatbot) {
            return ApiResponse::error('chatbot_inactive', 'Chatbot is currently unavailable.', 503);
        }

        return response()->stream(function () use ($orchestrator, $chatbot, $conversation, $validated): void {
            $orchestrator->handleVisitorMessageStream(
                $chatbot,
                $conversation,
                $validated['message'],
                function (string $event, array $payload): void {
                    echo "event: {$event}\n";
                    echo 'data: '.json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n\n";
                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    flush();
                },
                $validated['client_message_id'] ?? null,
            );
        }, 200, [
            'Content-Type' => 'text/event-stream; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'conversation_id' => ['required', 'string', 'max:64'],
        ]);

        /** @var Visitor $visitor */
        $visitor = $request->attributes->get('visitor');
        $conversation = $this->resolveOwnedConversation($validated['conversation_id'], $visitor);

        if (! $conversation) {
            return ApiResponse::error('conversation_not_found', 'Conversation not found for this session.', 404);
        }

        $messages = $conversation->messages()
            ->whereIn('role', ['visitor', 'assistant'])
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->map(fn (Message $m): array => [
                'id' => $m->id,
                'role' => $m->role,
                'content' => $m->content,
                'status' => $m->status,
                'actions' => $m->metadata['actions'] ?? [],
                'quick_replies' => $m->metadata['quick_replies'] ?? [],
                'created_at' => $m->created_at?->toIso8601String(),
            ]);

        return ApiResponse::success([
            'conversation_id' => $conversation->public_id,
            'status' => $conversation->status,
            'messages' => $messages,
        ]);
    }

    public function feedback(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'conversation_id' => ['required', 'string', 'max:64'],
            'message_id' => ['required', 'integer'],
            'rating' => ['required', 'in:positive,negative'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var Visitor $visitor */
        $visitor = $request->attributes->get('visitor');
        $conversation = $this->resolveOwnedConversation($validated['conversation_id'], $visitor);

        if (! $conversation) {
            return ApiResponse::error('conversation_not_found', 'Conversation not found for this session.', 404);
        }

        $message = $conversation->messages()
            ->where('id', $validated['message_id'])
            ->where('role', 'assistant')
            ->first();

        if (! $message) {
            return ApiResponse::error('message_not_found', 'Assistant message not found in this conversation.', 404);
        }

        $feedback = ChatFeedback::updateOrCreate(
            ['message_id' => $message->id],
            [
                'conversation_id' => $conversation->id,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
                'created_at' => now('UTC'),
            ]
        );

        return ApiResponse::success([
            'feedback_id' => $feedback->id,
            'rating' => $feedback->rating,
        ]);
    }

    public function lead(StoreLeadRequest $request, LeadService $leads): JsonResponse
    {
        $validated = $request->validated();
        $conversationId = (string) $request->input('conversation_id', '');

        /** @var Visitor $visitor */
        $visitor = $request->attributes->get('visitor');
        $conversation = $conversationId !== '' ? $this->resolveOwnedConversation($conversationId, $visitor) : null;

        if ($conversationId !== '' && ! $conversation) {
            return ApiResponse::error('conversation_not_found', 'Conversation not found for this session.', 404);
        }

        $chatbot = Chatbot::with('setting')->findOrFail($visitor->chatbot_id);

        $lead = $leads->createLead($chatbot, [
            ...$validated,
            'consent_text' => (string) $request->input(
                'consent_text',
                'I consent to The Vision Tech using my enquiry details to respond to my project request.'
            ),
            'consent_version' => 'v1',
            'source' => 'widget',
        ], $conversation);

        if (config('mail.default') !== 'log' && filled($chatbot->setting?->official_contact_email)) {
            SendLeadNotificationJob::dispatch($lead->id, (string) $chatbot->setting->official_contact_email);
        }

        return ApiResponse::success([
            'lead_id' => $lead->id,
            'status' => $lead->status,
            'contact_url' => $chatbot->setting?->official_contact_url,
            'message' => 'Thank you. Your project enquiry has been submitted.',
        ], 201);
    }

    public function end(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'conversation_id' => ['required', 'string', 'max:64'],
        ]);

        /** @var Visitor $visitor */
        $visitor = $request->attributes->get('visitor');
        $conversation = $this->resolveOwnedConversation($validated['conversation_id'], $visitor);

        if (! $conversation) {
            return ApiResponse::error('conversation_not_found', 'Conversation not found for this session.', 404);
        }

        if ($conversation->status === 'open') {
            $conversation->forceFill([
                'status' => 'resolved',
                'ended_at' => now('UTC'),
            ])->save();
        }

        return ApiResponse::success([
            'conversation_id' => $conversation->public_id,
            'status' => $conversation->status,
        ]);
    }

    private function resolveOwnedConversation(string $publicId, Visitor $visitor): ?Conversation
    {
        return Conversation::query()
            ->where('public_id', $publicId)
            ->where('visitor_id', $visitor->id)
            ->where('chatbot_id', $visitor->chatbot_id)
            ->first();
    }
}
