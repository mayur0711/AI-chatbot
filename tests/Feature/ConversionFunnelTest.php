<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Chatbot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversionFunnelTest extends TestCase
{
    use RefreshDatabase;

    public function test_widget_events_are_recorded_and_summarized_in_analytics(): void
    {
        $admin = Admin::factory()->create();
        $chatbot = Chatbot::factory()->defaultBot()->create();

        $events = [
            ['event_type' => 'widget_opened', 'page_path' => '/shopify-development'],
            ['event_type' => 'widget_opened', 'page_path' => '/shopify-development'],
            ['event_type' => 'prompt_clicked', 'page_path' => '/shopify-development'],
            ['event_type' => 'first_message', 'page_path' => '/shopify-development'],
            ['event_type' => 'lead_form_opened', 'page_path' => '/shopify-development'],
            ['event_type' => 'lead_submitted', 'page_path' => '/shopify-development'],
        ];

        foreach ($events as $event) {
            $this->postJson('/api/v1/widget/events', [
                'chatbot_id' => $chatbot->public_id,
                'event_type' => $event['event_type'],
                'page_path' => $event['page_path'],
                'session_key' => 'sess_123',
            ])->assertStatus(201)->assertJsonPath('data.recorded', true);
        }

        // Invalid event type is rejected
        $this->postJson('/api/v1/widget/events', [
            'chatbot_id' => $chatbot->public_id,
            'event_type' => 'invalid_event',
        ])->assertStatus(422);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.analytics'))
            ->assertOk()
            ->assertSee('Widget Conversion Funnel')
            ->assertSee('Top Pages by Widget Activity')
            ->assertSee('/shopify-development');
    }
}
