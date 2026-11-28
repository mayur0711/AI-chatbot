<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\AdminNote;
use App\Models\Chatbot;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Visitor;
use App\Models\Website;
use Illuminate\Support\Facades\DB;

class ConversationService
{
    public function __construct(
        private readonly AdminActivityLogger $logger,
    ) {}

    public function startConversation(Chatbot $chatbot, Visitor $visitor, ?Website $website = null, ?string $pageUrl = null): Conversation
    {
        return Conversation::create([
            'chatbot_id' => $chatbot->id,
            'visitor_id' => $visitor->id,
            'website_id' => $website?->id,
            'status' => 'open',
            'page_url' => $pageUrl,
            'started_at' => now('UTC'),
            'last_message_at' => now('UTC'),
        ]);
    }

    public function appendMessage(
        Conversation $conversation,
        string $role,
        string $content,
        string $status = 'completed',
        ?int $responseTimeMs = null,
        ?array $sourceLabels = null,
        ?array $metadata = null,
    ): Message {
        return DB::transaction(function () use ($conversation, $role, $content, $status, $responseTimeMs, $sourceLabels, $metadata): Message {
            $now = now('UTC');

            $message = $conversation->messages()->create([
                'role' => $role,
                'content' => $content,
                'status' => $status,
                'response_time_ms' => $responseTimeMs,
                'source_labels' => $sourceLabels,
                'metadata' => $metadata,
                'created_at' => $now,
            ]);

            $conversation->forceFill(['last_message_at' => $now])->save();

            return $message;
        });
    }

    public function addAdminNote(Conversation $conversation, Admin $admin, string $body): AdminNote
    {
        $note = $conversation->adminNotes()->create([
            'admin_id' => $admin->id,
            'body' => $body,
        ]);

        $this->logger->log($admin, 'conversation.note_added', Conversation::class, $conversation->id);

        return $note;
    }
}
