<?php

namespace Tests\Feature;

use App\Contracts\Ai\AiProviderInterface;
use App\Contracts\Ai\AiResponseResult;
use App\Models\Chatbot;
use App\Models\ChatbotSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageActionsTest extends TestCase
{
    use RefreshDatabase;

    private function bindFakeProvider(): void
    {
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
                return new AiResponseResult(
                    'We build custom Shopify stores and can schedule a consultation call with our team.',
                    'gpt-4o-mini',
                    15,
                    18,
                    1,
                );
            }

            public function streamResponse(string $systemPrompt, array $messages, ?string $vectorStoreId = null, array $options = [], ?callable $onDelta = null): AiResponseResult
            {
                $text = 'We build custom Shopify stores and can schedule a consultation call with our team.';
                if ($onDelta !== null) {
                    $onDelta($text);
                }

                return new AiResponseResult($text, 'gpt-4o-mini', 15, 18, 1);
            }
        });
    }

    public function test_chat_message_and_history_include_rich_actions_and_quick_replies(): void
    {
        $this->bindFakeProvider();

        $chatbot = Chatbot::create([
            'public_id' => 'cb_actions_test',
            'slug' => 'the-vision-tech-actions-test',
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

        $startRes = $this->postJson('/api/v1/chat/start', [
            'chatbot_id' => $chatbot->public_id,
        ])->assertStatus(201);

        $conversationId = $startRes->json('data.conversation_id');
        $visitorToken = $startRes->json('data.visitor_token');

        $msgRes = $this->withHeaders([
            'X-Visitor-Token' => $visitorToken,
        ])->postJson('/api/v1/chat/message', [
            'conversation_id' => $conversationId,
            'message' => 'Can you build a Shopify store and give me a quote?',
        ])->assertOk();

        $msgRes->assertJsonPath('data.assistant_message.actions.0.type', 'lead_form')
            ->assertJsonPath('data.assistant_message.actions.0.label', 'Request a Quote')
            ->assertJsonPath('data.assistant_message.actions.1.type', 'link')
            ->assertJsonPath('data.assistant_message.actions.1.url', 'https://thevisiontech.com/contact-us')
            ->assertJsonCount(3, 'data.assistant_message.quick_replies');

        $historyRes = $this->withHeaders([
            'X-Visitor-Token' => $visitorToken,
        ])->getJson("/api/v1/chat/history?conversation_id={$conversationId}")
            ->assertOk();

        $historyRes->assertJsonPath('data.messages.1.actions.0.type', 'lead_form')
            ->assertJsonCount(3, 'data.messages.1.quick_replies');
    }
}
