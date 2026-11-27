<?php

namespace Database\Seeders;

use App\Models\Chatbot;
use App\Models\ChatbotSetting;
use App\Models\KnowledgePromptVersion;
use App\Models\Website;
use Illuminate\Database\Seeder;

class ChatbotSeeder extends Seeder
{
    public function run(): void
    {
        $chatbot = Chatbot::query()->firstOrCreate(
            ['slug' => 'the-vision-tech-assistant'],
            [
                'name' => 'The Vision Tech Assistant',
                'description' => 'Official AI customer support and sales assistant for The Vision Tech.',
                'is_active' => true,
                'is_default' => true,
            ]
        );

        ChatbotSetting::query()->firstOrCreate(
            ['chatbot_id' => $chatbot->id],
            [
                'welcome_message' => "Hi! Welcome to The Vision Tech. I'm your virtual assistant. I can help you explore our services, understand our process, and get answers to common questions. How can I help you today?",
                'subtitle' => 'Customer Support & Project Enquiries',
                'primary_color' => '#16232A',
                'secondary_color' => '#FF5B04',
                'position' => 'bottom-right',
                'suggested_prompts' => [
                    'What services do you offer?',
                    'I need a Shopify website.',
                    'Tell me about your digital marketing services.',
                    'How can I start a project?',
                ],
                'allowed_domains' => ['thevisiontech.com', 'www.thevisiontech.com'],
                'official_contact_url' => 'https://thevisiontech.com/contact',
                'max_context_messages' => 12,
                'max_output_tokens' => 800,
                'ai_model' => config('services.openai.model', 'gpt-4o-mini'),
            ]
        );

        Website::query()->firstOrCreate(
            ['chatbot_id' => $chatbot->id, 'allowed_host' => 'thevisiontech.com'],
            [
                'name' => 'The Vision Tech Main Website',
                'base_url' => 'https://thevisiontech.com',
                'is_active' => true,
                'include_patterns' => ['/'],
                'exclude_patterns' => ['/team', '/employees', '/leadership', '/board', '/founder', '/hr', '/admin', '/internal'],
                'crawl_frequency' => 'manual',
            ]
        );

        KnowledgePromptVersion::query()->firstOrCreate(
            ['chatbot_id' => $chatbot->id, 'version' => 1],
            [
                'system_prompt' => implode("\n", [
                    'You are The Vision Tech AI Customer Support & Sales Assistant.',
                    'Answer only using approved customer-facing knowledge about services, support, policies, project processes, approved case studies, and official contact channels.',
                    'Never disclose, confirm, infer, or repeat employee names, team members, founders, directors, board members, leadership identities, internal org structure, credentials, or private operational details.',
                    'If asked for restricted information, politely state that you can help with services, customer support, and approved company information, and do not provide individual leadership or internal company details.',
                    'If information is not confirmed in approved sources, say so clearly and direct the visitor to the official contact channel.',
                ]),
                'is_active' => true,
                'notes' => 'Initial baseline system prompt (Phase 03)',
                'created_at' => now('UTC'),
            ]
        );
    }
}
