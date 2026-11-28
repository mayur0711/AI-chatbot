<?php

namespace Tests\Feature;

use App\Contracts\Ai\AiProviderInterface;
use App\Contracts\Ai\AiResponseResult;
use App\Models\Chatbot;
use App\Models\ChatbotSetting;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatStreamingTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveChatbot(): Chatbot
    {
        $chatbot = Chatbot::create([
            'public_id' => 'cb_stream_test',
            'slug' => 'the-vision-tech-stream-test',
            'name' => 'The Vision Tech Assistant',
            'is_active' => true,
        ]);

        ChatbotSetting::create([
            'chatbot_id' => $chatbot->id,
            'subtitle' => 'Support',
            'welcome_message' => 'Hello!',
            'primary_color' => '#16232A',
            'secondary_color' => '#FF5B04',
            'position' => 'bottom-right',
            'official_contact_url' => 'https://thevisiontech.com/contact-us',
            'max_context_messages' => 12,
            'max_output_tokens' => 800,
        ]);

        return $chatbot;
    }

    public function test_streaming_endpoint_requires_visitor_token(): void
    {
        $this->postJson('/api/v1/chat/message/stream', [
            'conversation_id' => 'conv_missing',
            'message' => 'Hello',
        ])->assertStatus(401);
    }

    public function test_streaming_endpoint_emits_sse_events_and_persists_messages(): void
    {
        $chatbot = $this->createActiveChatbot();

        $this->app->bind(AiProviderInterface::class, fn () => new class implements AiProviderInterface
        {
            public function createVectorStore(string $name): string
            {
                return 'vs_test';
            }

            public function uploadFile(string $absolutePath, string $filename): string
            {
                return 'file_test';
            }

            public function attachFileToVectorStore(string $vectorStoreId, string $fileId): array
            {
                return ['id' => $fileId, 'status' => 'completed'];
            }

            public function getVectorStoreFileStatus(string $vectorStoreId, string $fileId): string
            {
                return 'completed';
            }

            public function removeFileFromVectorStore(string $vectorStoreId, string $fileId): void {}

            public function generateResponse(string $systemPrompt, array $messages, ?string $vectorStoreId = null, array $options = []): AiResponseResult
            {
                return new AiResponseResult('We build Shopify stores.', 'gpt-4o-mini', 10, 8, 1);
            }

            public function streamResponse(string $systemPrompt, array $messages, ?string $vectorStoreId = null, array $options = [], ?callable $onDelta = null): AiResponseResult
            {
                if ($onDelta !== null) {
                    $onDelta('We build ');
                    $onDelta('Shopify stores.');
                }

                return new AiResponseResult('We build Shopify stores.', 'gpt-4o-mini', 10, 8, 1);
            }
        });

        $startRes = $this->postJson('/api/v1/chat/start', [
            'chatbot_id' => $chatbot->public_id,
        ])->assertStatus(201);

        $conversationId = $startRes->json('data.conversation_id');
        $visitorToken = $startRes->json('data.visitor_token');

        $streamRes = $this->withHeaders([
            'X-Visitor-Token' => $visitorToken,
        ])->postJson('/api/v1/chat/message/stream', [
            'conversation_id' => $conversationId,
            'message' => 'Do you build Shopify stores?',
            'client_message_id' => 'client-stream-1',
        ]);

        $streamRes->assertStatus(200);
        $this->assertStringContainsString('text/event-stream', (string) $streamRes->headers->get('Content-Type'));

        $body = $streamRes->streamedContent();

        $this->assertStringContainsString("event: start\n", $body);
        $this->assertStringContainsString("event: delta\n", $body);
        $this->assertStringContainsString('We build ', $body);
        $this->assertStringContainsString('Shopify stores.', $body);
        $this->assertStringContainsString("event: done\n", $body);

        $conversation = Conversation::where('public_id', $conversationId)->firstOrFail();
        $this->assertSame(2, Message::where('conversation_id', $conversation->id)->count());
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => 'We build Shopify stores.',
            'status' => 'completed',
        ]);

        // Duplicate client_message_id does not create extra messages
        $dupRes = $this->withHeaders([
            'X-Visitor-Token' => $visitorToken,
        ])->postJson('/api/v1/chat/message/stream', [
            'conversation_id' => $conversationId,
            'message' => 'Do you build Shopify stores?',
            'client_message_id' => 'client-stream-1',
        ])->assertStatus(200);

        $dupBody = $dupRes->streamedContent();
        $this->assertStringContainsString('"duplicate":true', $dupBody);
        $this->assertSame(2, Message::where('conversation_id', $conversation->id)->count());
    }
}
