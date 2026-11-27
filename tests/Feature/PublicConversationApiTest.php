<?php

namespace Tests\Feature;

use App\Models\Chatbot;
use App\Models\ChatbotSetting;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicConversationApiTest extends TestCase
{
    use RefreshDatabase;

    private Chatbot $chatbot;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.openai.api_key' => 'sk-test-placeholder']);

        $this->chatbot = Chatbot::factory()->defaultBot()->create();
        ChatbotSetting::create([
            'chatbot_id' => $this->chatbot->id,
            'welcome_message' => 'Hi! How can I help?',
            'subtitle' => 'Support & Sales',
            'primary_color' => '#16232A',
            'secondary_color' => '#FF5B04',
            'position' => 'bottom-right',
            'suggested_prompts' => ['What services do you offer?'],
            'official_contact_url' => 'https://thevisiontech.com/contact-us',
            'max_context_messages' => 10,
            'max_output_tokens' => 600,
        ]);
    }

    public function test_widget_config_exposes_only_public_fields(): void
    {
        $response = $this->getJson("/api/v1/widget/config?chatbot_id={$this->chatbot->public_id}");

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.chatbot_id', $this->chatbot->public_id)
            ->assertJsonPath('data.primary_color', '#16232A');

        $content = (string) $response->getContent();
        $this->assertStringNotContainsString('sk-test-placeholder', $content);
    }

    public function test_visitor_can_start_message_deduplicate_read_history_rate_and_end_conversation(): void
    {
        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'id' => 'resp_1',
                'model' => 'gpt-4o-mini',
                'output' => [[
                    'type' => 'message',
                    'content' => [['type' => 'output_text', 'text' => 'We build custom Shopify stores.']],
                ]],
                'usage' => ['input_tokens' => 120, 'output_tokens' => 15],
            ], 200),
        ]);

        $start = $this->postJson('/api/v1/chat/start', [
            'chatbot_id' => $this->chatbot->public_id,
            'page_url' => 'https://thevisiontech.com/services',
        ])->assertCreated();

        $token = (string) $start->json('data.visitor_token');
        $conversationId = (string) $start->json('data.conversation_id');
        $this->assertStringStartsWith('vt_', $token);

        // Send message
        $msg = $this->withHeader('X-Visitor-Token', $token)
            ->postJson('/api/v1/chat/message', [
                'conversation_id' => $conversationId,
                'message' => 'What do you build?',
                'client_message_id' => 'msg-uuid-1',
            ])
            ->assertOk()
            ->assertJsonPath('data.duplicate', false)
            ->assertJsonPath('data.assistant_message.content', 'We build custom Shopify stores.');

        $assistantMessageId = (int) $msg->json('data.assistant_message.id');

        // Duplicate client_message_id returns cached pair without calling OpenAI again
        $this->withHeader('X-Visitor-Token', $token)
            ->postJson('/api/v1/chat/message', [
                'conversation_id' => $conversationId,
                'message' => 'What do you build?',
                'client_message_id' => 'msg-uuid-1',
            ])
            ->assertOk()
            ->assertJsonPath('data.duplicate', true)
            ->assertJsonPath('data.assistant_message.id', $assistantMessageId);

        Http::assertSentCount(1);

        // History
        $this->withHeader('X-Visitor-Token', $token)
            ->getJson("/api/v1/chat/history?conversation_id={$conversationId}")
            ->assertOk()
            ->assertJsonCount(2, 'data.messages');

        // Feedback
        $this->withHeader('X-Visitor-Token', $token)
            ->postJson('/api/v1/chat/feedback', [
                'conversation_id' => $conversationId,
                'message_id' => $assistantMessageId,
                'rating' => 'positive',
            ])
            ->assertOk()
            ->assertJsonPath('data.rating', 'positive');

        // End conversation
        $this->withHeader('X-Visitor-Token', $token)
            ->postJson('/api/v1/chat/end', [
                'conversation_id' => $conversationId,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved');

        // Cannot post after ending
        $this->withHeader('X-Visitor-Token', $token)
            ->postJson('/api/v1/chat/message', [
                'conversation_id' => $conversationId,
                'message' => 'One more question',
            ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'conversation_closed');
    }

    public function test_visitor_cannot_access_another_visitors_conversation_or_use_expired_token(): void
    {
        $startA = $this->postJson('/api/v1/chat/start', ['chatbot_id' => $this->chatbot->public_id])->assertCreated();
        $startB = $this->postJson('/api/v1/chat/start', ['chatbot_id' => $this->chatbot->public_id])->assertCreated();

        $convA = (string) $startA->json('data.conversation_id');
        $tokenB = (string) $startB->json('data.visitor_token');

        // Visitor B attempts to read or post to Visitor A's conversation
        $this->withHeader('X-Visitor-Token', $tokenB)
            ->getJson("/api/v1/chat/history?conversation_id={$convA}")
            ->assertNotFound()
            ->assertJsonPath('error.code', 'conversation_not_found');

        $this->withHeader('X-Visitor-Token', $tokenB)
            ->postJson('/api/v1/chat/message', [
                'conversation_id' => $convA,
                'message' => 'Hijack attempt',
            ])
            ->assertNotFound();

        // Missing token
        $this->flushHeaders();
        $this->getJson("/api/v1/chat/history?conversation_id={$convA}")
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'missing_visitor_token');

        // Expired token
        Visitor::query()->update(['expires_at' => now('UTC')->subHours(2)->toDateTimeString()]);
        $this->withHeader('X-Visitor-Token', $tokenB)
            ->getJson('/api/v1/chat/history?conversation_id=nonexistent')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'invalid_or_expired_session');
    }
}
