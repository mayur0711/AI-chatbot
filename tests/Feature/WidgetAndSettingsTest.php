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
                'proactive_enabled' => true,
                'proactive_message' => 'Need a Shopify store? Chat with us!',
                'proactive_delay_seconds' => 5,
                'proactive_scroll_percent' => 35,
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
            ->assertJsonPath('data.proactive_greeting.enabled', true)
            ->assertJsonPath('data.proactive_greeting.message', 'Need a Shopify store? Chat with us!')
            ->assertJsonPath('data.proactive_greeting.delay_seconds', 5)
            ->assertJsonPath('data.proactive_greeting.scroll_percent', 35)
            ->assertJsonCount(2, 'data.suggested_prompts');
    }

    public function test_per_page_widget_rules_override_config_when_path_matches(): void
    {
        $admin = Admin::factory()->create();
        $chatbot = Chatbot::factory()->defaultBot()->create();
        ChatbotSetting::create([
            'chatbot_id' => $chatbot->id,
            'welcome_message' => 'Default welcome',
            'proactive_enabled' => true,
            'proactive_message' => 'Default teaser',
            'primary_color' => '#16232A',
            'secondary_color' => '#FF5B04',
            'position' => 'bottom-right',
            'suggested_prompts' => ['Default prompt'],
            'max_context_messages' => 12,
            'max_output_tokens' => 800,
        ]);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.settings.update'), [
                'welcome_message' => 'Default welcome',
                'primary_color' => '#16232A',
                'secondary_color' => '#FF5B04',
                'position' => 'bottom-right',
                'proactive_enabled' => true,
                'proactive_message' => 'Default teaser',
                'max_context_messages' => 12,
                'max_output_tokens' => 800,
                'page_rules_present' => '1',
                'page_rules' => [
                    [
                        'path_pattern' => '/shopify*',
                        'welcome_message' => 'Welcome to our Shopify Services!',
                        'proactive_message' => 'Need help launching your Shopify store?',
                        'suggested_prompts_text' => "Shopify Plus pricing\nStore migration timeline",
                    ],
                ],
            ])
            ->assertRedirect(route('admin.settings'));

        $this->getJson("/api/v1/widget/config?chatbot_id={$chatbot->public_id}&page_path=/shopify-development")
            ->assertOk()
            ->assertJsonPath('data.matched_page_rule', '/shopify*')
            ->assertJsonPath('data.welcome_message', 'Welcome to our Shopify Services!')
            ->assertJsonPath('data.proactive_greeting.message', 'Need help launching your Shopify store?')
            ->assertJsonPath('data.suggested_prompts.0', 'Shopify Plus pricing')
            ->assertJsonCount(2, 'data.suggested_prompts');

        $this->getJson("/api/v1/widget/config?chatbot_id={$chatbot->public_id}&page_path=/about-us")
            ->assertOk()
            ->assertJsonPath('data.matched_page_rule', null)
            ->assertJsonPath('data.welcome_message', 'Default welcome')
            ->assertJsonPath('data.proactive_greeting.message', 'Default teaser');
    }
}
