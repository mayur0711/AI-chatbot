<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ApiUsage;
use App\Models\Chatbot;
use App\Models\ChatFeedback;
use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Message;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_analytics_reconciles_with_database_records_and_respects_filters(): void
    {
        $admin = Admin::factory()->create();
        $chatbot = Chatbot::factory()->defaultBot()->create();
        $visitor = Visitor::factory()->create(['chatbot_id' => $chatbot->id]);

        $conv1 = Conversation::factory()->create([
            'chatbot_id' => $chatbot->id,
            'visitor_id' => $visitor->id,
            'status' => 'open',
            'started_at' => now('UTC')->subDays(2),
        ]);
        $conv2 = Conversation::factory()->create([
            'chatbot_id' => $chatbot->id,
            'visitor_id' => $visitor->id,
            'status' => 'resolved',
            'started_at' => now('UTC'),
        ]);

        Message::create([
            'conversation_id' => $conv1->id,
            'role' => 'visitor',
            'content' => 'What services do you offer?',
            'status' => 'completed',
            'created_at' => now('UTC'),
        ]);
        $assistant = Message::create([
            'conversation_id' => $conv1->id,
            'role' => 'assistant',
            'content' => 'Shopify Plus and SEO.',
            'status' => 'completed',
            'response_time_ms' => 300,
            'created_at' => now('UTC'),
        ]);

        ChatFeedback::create([
            'conversation_id' => $conv1->id,
            'message_id' => $assistant->id,
            'rating' => 'positive',
            'created_at' => now('UTC'),
        ]);

        Lead::factory()->create([
            'chatbot_id' => $chatbot->id,
            'conversation_id' => $conv2->id,
            'interested_service' => 'Shopify Plus',
        ]);

        ApiUsage::create([
            'chatbot_id' => $chatbot->id,
            'model' => 'gpt-4o-mini',
            'operation' => 'response',
            'input_tokens' => 1000,
            'output_tokens' => 250,
            'file_search_calls' => 1,
            'estimated_cost_usd' => 0.0003,
            'status' => 'success',
            'created_at' => now('UTC'),
        ]);

        // Unauthenticated blocked
        $this->get('/admin/analytics')->assertRedirect('/admin/login');
        $this->get('/admin/analytics/export')->assertRedirect('/admin/login');

        $this->actingAs($admin, 'admin')
            ->get('/admin/analytics')
            ->assertOk()
            ->assertSee('50% (leads / total conversations)')
            ->assertSee('300 ms')
            ->assertSee('Estimate only (not provider invoice)');

        // Date filter excludes conv1 from 2 days ago
        $today = now('UTC')->format('Y-m-d');
        $this->actingAs($admin, 'admin')
            ->get("/admin/analytics?from={$today}&to={$today}")
            ->assertOk()
            ->assertSee('100% (leads / total conversations)');

        $csv = $this->actingAs($admin, 'admin')
            ->get('/admin/analytics/export')
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Estimated API Cost (USD)', $csv);
        $this->assertStringContainsString('Estimate only; distinct from actual OpenAI invoice', $csv);
    }
}
