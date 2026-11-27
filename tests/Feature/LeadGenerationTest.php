<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Models\Admin;
use App\Models\Chatbot;
use App\Models\ChatbotSetting;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_must_provide_valid_data_and_consent_to_submit_lead(): void
    {
        $chatbot = Chatbot::factory()->defaultBot()->create();
        ChatbotSetting::create([
            'chatbot_id' => $chatbot->id,
            'welcome_message' => 'Hello!',
            'official_contact_url' => 'https://thevisiontech.com/contact-us',
            'max_context_messages' => 10,
            'max_output_tokens' => 800,
        ]);

        $start = $this->postJson('/api/v1/chat/start', ['chatbot_id' => $chatbot->public_id])->assertCreated();
        $token = (string) $start->json('data.visitor_token');
        $convId = (string) $start->json('data.conversation_id');

        // Missing consent & invalid email rejected
        $this->withHeader('X-Visitor-Token', $token)
            ->postJson('/api/v1/chat/lead', [
                'conversation_id' => $convId,
                'name' => 'Aarav',
                'email' => 'not-an-email',
                'interested_service' => 'Shopify Development',
                'requirements' => 'Build store',
                'consent_accepted' => false,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'consent_accepted']);

        // Valid submission persisted & linked to conversation
        $res = $this->withHeader('X-Visitor-Token', $token)
            ->postJson('/api/v1/chat/lead', [
                'conversation_id' => $convId,
                'name' => 'Aarav Patel',
                'email' => 'aarav@example.com',
                'business_name' => 'Patel Goods',
                'interested_service' => 'Shopify Plus / B2B Development',
                'requirements' => 'Need B2B wholesale portal.',
                'consent_accepted' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.status', 'new')
            ->assertJsonPath('data.contact_url', 'https://thevisiontech.com/contact-us');

        $lead = Lead::findOrFail($res->json('data.lead_id'));
        $this->assertTrue($lead->consent_accepted);
        $this->assertNotNull($lead->consented_at);
        $this->assertSame($convId, $lead->conversation?->public_id);
    }

    public function test_admin_can_view_update_and_export_leads_with_csv_formula_protection(): void
    {
        $admin = Admin::factory()->create(['role' => AdminRole::Admin]);
        $chatbot = Chatbot::factory()->defaultBot()->create();

        $lead = Lead::factory()->create([
            'chatbot_id' => $chatbot->id,
            'name' => '=CMD("calc")',
            'email' => 'lead@example.com',
            'status' => 'new',
        ]);

        // Anonymous cannot access leads or export
        $this->get('/admin/leads')->assertRedirect('/admin/login');
        $this->get('/admin/leads/export')->assertRedirect('/admin/login');

        $this->actingAs($admin, 'admin')
            ->get('/admin/leads')
            ->assertOk()
            ->assertSee('lead@example.com');

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.leads.status', $lead), ['status' => 'qualified'])
            ->assertRedirect(route('admin.leads.show', $lead));

        $this->assertSame('qualified', $lead->fresh()->status);

        $csvResponse = $this->actingAs($admin, 'admin')
            ->get('/admin/leads/export')
            ->assertOk();

        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString("'=CMD", $csv);
        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $admin->id,
            'action' => 'lead.exported_csv',
        ]);
    }
}
