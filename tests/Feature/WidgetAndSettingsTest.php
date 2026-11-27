<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Chatbot;
use App\Models\ChatbotSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WidgetAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_compiled_widget_bundle_exists_and_contains_no_secrets(): void
    {
        $bundlePath = public_path('widget/widget.js');
        $this->assertFileExists($bundlePath);

        $content = (string) file_get_contents($bundlePath);
        $this->assertNotEmpty($content);
        $this->assertLessThan(50 * 1024, strlen($content));
        $this->assertStringNotContainsString('OPENAI_API_KEY', $content);
        $this->assertStringContainsString('attachShadow', $content);
    }

    public function test_widget_demo_page_renders_single_script_embed(): void
    {
        $chatbot = Chatbot::factory()->defaultBot()->create();

        $this->get('/widget-demo')
            ->assertOk()
            ->assertSee('/widget/widget.js', false)
            ->assertSee($chatbot->public_id, false);
    }

    public function test_admin_can_update_chatbot_settings_and_public_config_reflects_changes(): void
    {
        $admin = Admin::factory()->create();
        $chatbot = Chatbot::factory()->defaultBot()->create();
        ChatbotSetting::create([
            'chatbot_id' => $chatbot->id,
            'welcome_message' => 'Initial welcome',
            'primary_color' => '#16232A',
            'secondary_color' => '#FF5B04',
            'position' => 'bottom-right',
            'max_context_messages' => 12,
            'max_output_tokens' => 800,
        ]);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.settings.update'), [
                'subtitle' => 'Shopify & Growth Support',
                'welcome_message' => 'Updated welcome message!',
                'primary_color' => '#16232A',
                'secondary_color' => '#FF5B04',
                'position' => 'bottom-left',
                'suggested_prompts_text' => "What services do you offer?\nHow can I start a project?",
                'allowed_domains_text' => "thevisiontech.com\nwww.thevisiontech.com",
                'official_contact_url' => 'https://thevisiontech.com/contact-us',
                'max_context_messages' => 10,
                'max_output_tokens' => 700,
            ])
            ->assertRedirect(route('admin.settings'));

        $this->getJson("/api/v1/widget/config?chatbot_id={$chatbot->public_id}")
            ->assertOk()
            ->assertJsonPath('data.subtitle', 'Shopify & Growth Support')
            ->assertJsonPath('data.welcome_message', 'Updated welcome message!')
            ->assertJsonPath('data.position', 'bottom-left')
            ->assertJsonCount(2, 'data.suggested_prompts');
    }
}
