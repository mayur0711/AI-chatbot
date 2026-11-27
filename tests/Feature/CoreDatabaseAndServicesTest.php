<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Models\Admin;
use App\Models\ApiUsage;
use App\Models\Chatbot;
use App\Models\ChatFeedback;
use App\Models\KnowledgeFile;
use App\Models\KnowledgeSource;
use App\Models\KnowledgeStoreAssignment;
use App\Models\Lead;
use App\Models\Visitor;
use App\Models\Website;
use App\Services\ChatbotService;
use App\Services\ConversationService;
use App\Services\KnowledgeSourceService;
use App\Services\LeadService;
use Database\Seeders\ChatbotSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class CoreDatabaseAndServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_chatbot_seeder_is_idempotent_and_creates_default_records(): void
    {
        $this->seed(ChatbotSeeder::class);
        $this->seed(ChatbotSeeder::class);

        $this->assertDatabaseCount('chatbots', 1);
        $this->assertDatabaseCount('chatbot_settings', 1);
        $this->assertDatabaseCount('websites', 1);
        $this->assertDatabaseCount('knowledge_prompt_versions', 1);

        $chatbot = Chatbot::firstOrFail();
        $this->assertTrue($chatbot->is_default);
        $this->assertSame('thevisiontech.com', $chatbot->websites()->firstOrFail()->allowed_host);
        $this->assertTrue($chatbot->promptVersions()->where('is_active', true)->exists());
    }

    public function test_relational_models_and_constraints_work_as_expected(): void
    {
        $admin = Admin::factory()->superAdmin()->create();
        $chatbot = Chatbot::factory()->defaultBot()->create();
        $website = Website::factory()->create(['chatbot_id' => $chatbot->id]);
        $visitor = Visitor::factory()->create(['chatbot_id' => $chatbot->id]);

        /** @var ConversationService $conversationService */
        $conversationService = app(ConversationService::class);
        $conversation = $conversationService->startConversation($chatbot, $visitor, $website, 'https://thevisiontech.com/services');

        $visitorMsg = $conversationService->appendMessage($conversation, 'visitor', 'What services do you offer?');
        $assistantMsg = $conversationService->appendMessage($conversation, 'assistant', 'We offer Shopify and digital marketing.', 'completed', 420, ['Services Overview']);

        $note = $conversationService->addAdminNote($conversation, $admin, 'High-intent Shopify prospect.');

        // Admin notes remain separate from visitor-visible messages
        $this->assertCount(2, $conversation->messages()->get());
        $this->assertCount(1, $conversation->adminNotes()->get());
        $this->assertSame($note->body, $conversation->adminNotes()->firstOrFail()->body);

        ChatFeedback::create([
            'conversation_id' => $conversation->id,
            'message_id' => $assistantMsg->id,
            'rating' => 'positive',
            'created_at' => now('UTC'),
        ]);

        // Unique constraint prevents duplicate feedback on the same message
        $this->expectException(QueryException::class);
        ChatFeedback::create([
            'conversation_id' => $conversation->id,
            'message_id' => $assistantMsg->id,
            'rating' => 'negative',
            'created_at' => now('UTC'),
        ]);
    }

    public function test_knowledge_and_lead_services_record_audit_logs_and_relationships(): void
    {
        $admin = Admin::factory()->create();
        $chatbot = Chatbot::factory()->create();
        $source = KnowledgeSource::factory()->create(['chatbot_id' => $chatbot->id]);

        $file = KnowledgeFile::create([
            'knowledge_source_id' => $source->id,
            'disk' => 'knowledge',
            'original_path' => 'docs/services.pdf',
            'original_filename' => 'services.pdf',
            'mime_type' => 'application/pdf',
            'file_size_bytes' => 1024,
            'checksum' => hash('sha256', 'services'),
        ]);

        KnowledgeStoreAssignment::create([
            'chatbot_id' => $chatbot->id,
            'knowledge_source_id' => $source->id,
            'vector_store_id' => 'vs_test_123',
            'status' => 'pending',
        ]);

        /** @var KnowledgeSourceService $knowledgeService */
        $knowledgeService = app(KnowledgeSourceService::class);
        $knowledgeService->approve($source, $admin);

        $this->assertSame('approved', $source->fresh()->status);
        $this->assertSame($admin->id, $source->fresh()->reviewed_by);
        $this->assertCount(1, $source->files()->get());
        $this->assertSame($file->id, $source->files()->firstOrFail()->id);
        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $admin->id,
            'action' => 'knowledge_source.approved',
            'target_id' => $source->id,
        ]);

        /** @var LeadService $leadService */
        $leadService = app(LeadService::class);
        $lead = $leadService->createLead($chatbot, [
            'name' => 'Aarav Patel',
            'email' => 'aarav@example.com',
            'interested_service' => 'Shopify Development',
            'requirements' => 'Need a custom storefront.',
            'consent_accepted' => true,
            'consent_text' => 'I agree to be contacted.',
        ]);
        $leadService->updateStatus($lead, 'qualified', $admin);

        $this->assertSame('qualified', $lead->fresh()->status);
        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $admin->id,
            'action' => 'lead.status_updated',
            'target_id' => $lead->id,
        ]);

        ApiUsage::create([
            'chatbot_id' => $chatbot->id,
            'model' => 'gpt-4o-mini',
            'operation' => 'response',
            'input_tokens' => 500,
            'output_tokens' => 150,
            'file_search_calls' => 1,
            'estimated_cost_usd' => 0.000165,
            'status' => 'success',
            'created_at' => now('UTC'),
        ]);

        $this->assertDatabaseCount('api_usage', 1);
    }

    public function test_policies_enforce_role_boundaries(): void
    {
        $admin = Admin::factory()->create(['role' => AdminRole::Admin]);
        $superAdmin = Admin::factory()->superAdmin()->create();
        $chatbot = Chatbot::factory()->create();
        $source = KnowledgeSource::factory()->create(['chatbot_id' => $chatbot->id]);
        $lead = Lead::factory()->create(['chatbot_id' => $chatbot->id]);

        $this->assertTrue(Gate::forUser($admin)->allows('update', $chatbot));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $chatbot));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $chatbot));

        $this->assertTrue(Gate::forUser($admin)->allows('approve', $source));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $source));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $source));

        $this->assertTrue(Gate::forUser($admin)->allows('export', Lead::class));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $lead));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $lead));

        /** @var ChatbotService $chatbotService */
        $chatbotService = app(ChatbotService::class);
        $setting = $chatbotService->updateSettings($chatbot, [
            'welcome_message' => 'Hello!',
            'primary_color' => '#16232A',
            'secondary_color' => '#FF5B04',
            'position' => 'bottom-right',
            'max_context_messages' => 10,
            'max_output_tokens' => 600,
        ], $admin);

        $this->assertSame('#16232A', $setting->primary_color);
    }

    public function test_api_v1_health_and_not_found_conventions(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.status', 'ok');

        $this->getJson('/api/v1/does-not-exist')
            ->assertNotFound()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error.code', 'not_found');
    }
}
