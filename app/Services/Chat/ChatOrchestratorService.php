<?php

namespace App\Services\Chat;

use App\Contracts\Ai\AiProviderInterface;
use App\Models\Chatbot;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\Ai\PromptManager;
use App\Services\Ai\ResponseValidator;
use App\Services\Ai\UsageTracker;
use App\Services\Ai\VectorStoreSyncService;
use App\Services\ConversationService;
use Illuminate\Support\Facades\Cache;
use Throwable;

class ChatOrchestratorService
{
    public function __construct(
        private readonly ConversationService $conversations,
        private readonly PromptManager $prompts,
        private readonly AiProviderInterface $provider,
        private readonly VectorStoreSyncService $vectorStores,
        private readonly ResponseValidator $validator,
        private readonly UsageTracker $usage,
        private readonly MessageActionResolver $actions,
    ) {}

    /**
     * @return array{visitor_message: Message, assistant_message: Message, duplicate: bool}
     */
    public function handleVisitorMessage(
        Chatbot $chatbot,
        Conversation $conversation,
        string $content,
        ?string $clientMessageId = null,
    ): array {
        $cleanContent = trim($content);

        if ($clientMessageId !== null && $clientMessageId !== '') {
            $dedupKey = "chat_dedup:{$conversation->id}:".sha1($clientMessageId);
            $cached = Cache::get($dedupKey);
            if (is_array($cached) && isset($cached['visitor_id'], $cached['assistant_id'])) {
                $existingVisitor = Message::find($cached['visitor_id']);
                $existingAssistant = Message::find($cached['assistant_id']);
                if ($existingVisitor && $existingAssistant) {
                    return [
                        'visitor_message' => $existingVisitor,
                        'assistant_message' => $existingAssistant,
                        'duplicate' => true,
                    ];
                }
            }
        }

        $visitorMessage = $this->conversations->appendMessage($conversation, 'visitor', $cleanContent, 'completed');

        $systemPrompt = $this->prompts->buildSystemPrompt($chatbot);
        $maxContext = $chatbot->setting?->max_context_messages ?? 12;
        $context = $this->prompts->buildBoundedContext($conversation, $maxContext);
        $vectorStoreId = $this->vectorStores->getActiveVectorStoreId($chatbot->id);

        $model = (string) ($chatbot->setting?->ai_model ?: config('services.openai.model', 'gpt-4o-mini'));
        $maxTokens = (int) ($chatbot->setting?->max_output_tokens ?: config('services.openai.max_output_tokens', 800));

        $started = microtime(true);

        try {
            $result = $this->provider->generateResponse($systemPrompt, $context, $vectorStoreId, [
                'model' => $model,
                'max_output_tokens' => $maxTokens,
            ]);

            $elapsedMs = (int) round((microtime(true) - $started) * 1000);
            $safeText = $this->validator->validate($result->text, $chatbot);
            $metadata = $this->actions->resolve($cleanContent, $safeText, $chatbot);

            $assistantMessage = $this->conversations->appendMessage(
                $conversation,
                'assistant',
                $safeText,
                'completed',
                $elapsedMs,
                $result->sourceLabels !== [] ? $result->sourceLabels : null,
                $metadata,
            );

            $this->usage->record(
                $chatbot,
                $result->model,
                'response',
                $result->inputTokens,
                $result->outputTokens,
                $result->fileSearchCalls,
                'success',
                null,
                $conversation,
                $assistantMessage,
            );
        } catch (Throwable) {
            $elapsedMs = (int) round((microtime(true) - $started) * 1000);
            $fallback = $this->validator->safeFallback($chatbot);

            $assistantMessage = $this->conversations->appendMessage(
                $conversation,
                'assistant',
                $fallback,
                'failed',
                $elapsedMs,
            );

            $this->usage->record(
                $chatbot,
                $model,
                'response',
                0,
                0,
                0,
                'failed',
                'provider_error',
                $conversation,
                $assistantMessage,
            );
        }

        if ($clientMessageId !== null && $clientMessageId !== '') {
            Cache::put(
                "chat_dedup:{$conversation->id}:".sha1($clientMessageId),
                ['visitor_id' => $visitorMessage->id, 'assistant_id' => $assistantMessage->id],
                now()->addMinutes(5)
            );
        }

        return [
            'visitor_message' => $visitorMessage,
            'assistant_message' => $assistantMessage,
            'duplicate' => false,
        ];
    }

    /**
     * Stream an AI response via an event emitter callback (`start`, `delta`, `done`).
     *
     * @param  callable(string, array<string, mixed>): void  $emit
     */
    public function handleVisitorMessageStream(
        Chatbot $chatbot,
        Conversation $conversation,
        string $content,
        callable $emit,
        ?string $clientMessageId = null,
    ): void {
        $cleanContent = trim($content);

        if ($clientMessageId !== null && $clientMessageId !== '') {
            $dedupKey = "chat_dedup:{$conversation->id}:".sha1($clientMessageId);
            $cached = Cache::get($dedupKey);
            if (is_array($cached) && isset($cached['visitor_id'], $cached['assistant_id'])) {
                $existingVisitor = Message::find($cached['visitor_id']);
                $existingAssistant = Message::find($cached['assistant_id']);
                if ($existingVisitor && $existingAssistant) {
                    $emit('start', [
                        'conversation_id' => $conversation->public_id,
                        'visitor_message' => $this->formatMessagePayload($existingVisitor),
                    ]);
                    $emit('delta', ['delta' => $existingAssistant->content]);
                    $emit('done', [
                        'conversation_id' => $conversation->public_id,
                        'duplicate' => true,
                        'visitor_message' => $this->formatMessagePayload($existingVisitor),
                        'assistant_message' => $this->formatMessagePayload($existingAssistant),
                    ]);

                    return;
                }
            }
        }

        $visitorMessage = $this->conversations->appendMessage($conversation, 'visitor', $cleanContent, 'completed');
        $emit('start', [
            'conversation_id' => $conversation->public_id,
            'visitor_message' => $this->formatMessagePayload($visitorMessage),
        ]);

        $systemPrompt = $this->prompts->buildSystemPrompt($chatbot);
        $maxContext = $chatbot->setting?->max_context_messages ?? 12;
        $context = $this->prompts->buildBoundedContext($conversation, $maxContext);
        $vectorStoreId = $this->vectorStores->getActiveVectorStoreId($chatbot->id);

        $model = (string) ($chatbot->setting?->ai_model ?: config('services.openai.model', 'gpt-4o-mini'));
        $maxTokens = (int) ($chatbot->setting?->max_output_tokens ?: config('services.openai.max_output_tokens', 800));

        $started = microtime(true);

        try {
            $result = $this->provider->streamResponse(
                $systemPrompt,
                $context,
                $vectorStoreId,
                [
                    'model' => $model,
                    'max_output_tokens' => $maxTokens,
                ],
                function (string $delta) use ($emit): void {
                    if ($delta !== '') {
                        $emit('delta', ['delta' => $delta]);
                    }
                },
            );

            $elapsedMs = (int) round((microtime(true) - $started) * 1000);
            $safeText = $this->validator->validate($result->text, $chatbot);
            $metadata = $this->actions->resolve($cleanContent, $safeText, $chatbot);

            $assistantMessage = $this->conversations->appendMessage(
                $conversation,
                'assistant',
                $safeText,
                'completed',
                $elapsedMs,
                $result->sourceLabels !== [] ? $result->sourceLabels : null,
                $metadata,
            );

            $this->usage->record(
                $chatbot,
                $result->model,
                'response',
                $result->inputTokens,
                $result->outputTokens,
                $result->fileSearchCalls,
                'success',
                null,
                $conversation,
                $assistantMessage,
            );
        } catch (Throwable) {
            $elapsedMs = (int) round((microtime(true) - $started) * 1000);
            $fallback = $this->validator->safeFallback($chatbot);

            $assistantMessage = $this->conversations->appendMessage(
                $conversation,
                'assistant',
                $fallback,
                'failed',
                $elapsedMs,
            );

            $this->usage->record(
                $chatbot,
                $model,
                'response',
                0,
                0,
                0,
                'failed',
                'provider_error',
                $conversation,
                $assistantMessage,
            );
        }

        if ($clientMessageId !== null && $clientMessageId !== '') {
            Cache::put(
                "chat_dedup:{$conversation->id}:".sha1($clientMessageId),
                ['visitor_id' => $visitorMessage->id, 'assistant_id' => $assistantMessage->id],
                now()->addMinutes(5)
            );
        }

        $emit('done', [
            'conversation_id' => $conversation->public_id,
            'duplicate' => false,
            'visitor_message' => $this->formatMessagePayload($visitorMessage),
            'assistant_message' => $this->formatMessagePayload($assistantMessage),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatMessagePayload(Message $message): array
    {
        return [
            'id' => $message->id,
            'role' => $message->role,
            'content' => $message->content,
            'status' => $message->status,
            'actions' => $message->metadata['actions'] ?? [],
            'quick_replies' => $message->metadata['quick_replies'] ?? [],
            'created_at' => $message->created_at?->toIso8601String(),
        ];
    }
}
