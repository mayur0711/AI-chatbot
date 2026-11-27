<?php

namespace Tests\Feature;

use App\Contracts\Ai\AiProviderInterface;
use App\Models\Chatbot;
use App\Models\ChatbotSetting;
use App\Models\Conversation;
use App\Models\KnowledgeFile;
use App\Models\KnowledgeSource;
use App\Models\Visitor;
use App\Services\Ai\PromptManager;
use App\Services\Ai\ResponseValidator;
use App\Services\Ai\UsageTracker;
use App\Services\Ai\VectorStoreSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class OpenAiRagIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('knowledge');
        config(['services.openai.api_key' => 'sk-test-placeholder-never-used']);
    }

    public function test_openai_responses_provider_calls_responses_api_with_file_search(): void
    {
        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'id' => 'resp_123',
                'model' => 'gpt-4o-mini',
                'output' => [
                    ['type' => 'file_search_call', 'id' => 'fs_1', 'status' => 'completed'],
                    [
                        'type' => 'message',
                        'content' => [
                            ['type' => 'output_text', 'text' => 'We offer Shopify store builds, migrations, and SEO.'],
                        ],
                    ],
                ],
                'usage' => [
                    'input_tokens' => 420,
                    'output_tokens' => 28,
                ],
            ], 200),
        ]);

        /** @var AiProviderInterface $provider */
        $provider = app(AiProviderInterface::class);
        $result = $provider->generateResponse(
            'System rules',
            [['role' => 'visitor', 'content' => 'What services do you offer?']],
            'vs_approved_123',
            ['max_output_tokens' => 500, 'max_num_results' => 5]
        );

        $this->assertSame('We offer Shopify store builds, migrations, and SEO.', $result->text);
        $this->assertSame(420, $result->inputTokens);
        $this->assertSame(28, $result->outputTokens);
        $this->assertSame(1, $result->fileSearchCalls);

        Http::assertSent(function (Request $request): bool {
            $body = $request->data();

            return $request->url() === 'https://api.openai.com/v1/responses'
                && $body['tools'][0]['type'] === 'file_search'
                && $body['tools'][0]['vector_store_ids'] === ['vs_approved_123']
                && $body['tools'][0]['max_num_results'] === 5;
        });
    }

    public function test_vector_store_sync_rejects_unapproved_sources_and_syncs_approved_sources(): void
    {
        $chatbot = Chatbot::factory()->defaultBot()->create();
        $pending = KnowledgeSource::factory()->create([
            'chatbot_id' => $chatbot->id,
            'status' => 'pending_review',
        ]);

        /** @var VectorStoreSyncService $sync */
        $sync = app(VectorStoreSyncService::class);

        try {
            $sync->syncApprovedSource($pending);
            $this->fail('Expected unapproved source to be rejected from Vector Store sync.');
        } catch (RuntimeException) {
            $this->assertTrue(true);
        }

        $approved = KnowledgeSource::factory()->approved()->create([
            'chatbot_id' => $chatbot->id,
            'security_flags' => ['risk_level' => 'clean', 'flags' => []],
        ]);
        $path = "extracted/{$chatbot->id}/{$approved->id}.txt";
        Storage::disk('knowledge')->put($path, 'Approved Shopify services content.');
        KnowledgeFile::create([
            'knowledge_source_id' => $approved->id,
            'disk' => 'knowledge',
            'original_path' => $path,
            'extracted_text_path' => $path,
            'original_filename' => 'services.txt',
            'mime_type' => 'text/plain',
            'file_size_bytes' => 34,
            'checksum' => hash('sha256', 'Approved Shopify services content.'),
        ]);

        Http::fake([
            'https://api.openai.com/v1/vector_stores' => Http::response(['id' => 'vs_abc123'], 200),
            'https://api.openai.com/v1/files' => Http::response(['id' => 'file_xyz789'], 200),
            'https://api.openai.com/v1/vector_stores/vs_abc123/files' => Http::response(['id' => 'file_xyz789', 'status' => 'completed'], 200),
        ]);

        $assignment = $sync->syncApprovedSource($approved);

        $this->assertSame('vs_abc123', $assignment->vector_store_id);
        $this->assertSame('active', $assignment->status);
        $this->assertSame('active', $approved->fresh()->status);
    }

    public function test_prompt_manager_and_response_validator_enforce_confidentiality_and_bounds(): void
    {
        $chatbot = Chatbot::factory()->defaultBot()->create();
        ChatbotSetting::create([
            'chatbot_id' => $chatbot->id,
            'welcome_message' => 'Welcome',
            'official_contact_url' => 'https://thevisiontech.com/contact-us',
            'max_context_messages' => 4,
            'max_output_tokens' => 800,
        ]);

        $visitor = Visitor::factory()->create(['chatbot_id' => $chatbot->id]);
        $conversation = Conversation::factory()->create([
            'chatbot_id' => $chatbot->id,
            'visitor_id' => $visitor->id,
        ]);

        for ($i = 1; $i <= 6; $i++) {
            $conversation->messages()->create([
                'role' => $i % 2 === 1 ? 'visitor' : 'assistant',
                'content' => "Message {$i}",
                'status' => 'completed',
                'created_at' => now('UTC')->addSeconds($i),
            ]);
        }

        /** @var PromptManager $promptManager */
        $promptManager = app(PromptManager::class);
        $prompt = $promptManager->buildSystemPrompt($chatbot);
        $context = $promptManager->buildBoundedContext($conversation, 4);

        $this->assertStringContainsString('NEVER disclose, confirm, infer, or repeat employee names', $prompt);
        $this->assertCount(4, $context);
        $this->assertSame('Message 3', $context[0]['content']);

        /** @var ResponseValidator $validator */
        $validator = app(ResponseValidator::class);
        $safe = $validator->validate('We offer Shopify Plus development.', $chatbot);
        $this->assertSame('We offer Shopify Plus development.', $safe);

        $blockedVs = $validator->validate('Internal store id is vs_secret123456.', $chatbot);
        $this->assertStringNotContainsString('vs_secret123456', $blockedVs);
        $this->assertStringContainsString('https://thevisiontech.com/contact-us', $blockedVs);

        $blockedKey = $validator->validate('Key is sk-proj-abcdefghijklmnopqrstuvwxyz123456', $chatbot);
        $this->assertStringNotContainsString('sk-proj-', $blockedKey);
    }

    public function test_usage_tracker_records_estimated_cost(): void
    {
        $chatbot = Chatbot::factory()->defaultBot()->create();

        /** @var UsageTracker $tracker */
        $tracker = app(UsageTracker::class);
        $usage = $tracker->record($chatbot, 'gpt-4o-mini', 'response', 1000, 500, 1);

        $this->assertDatabaseHas('api_usage', [
            'id' => $usage->id,
            'model' => 'gpt-4o-mini',
            'input_tokens' => 1000,
            'output_tokens' => 500,
            'file_search_calls' => 1,
            'status' => 'success',
        ]);
        $this->assertGreaterThan(0, (float) $usage->estimated_cost_usd);
    }
}
