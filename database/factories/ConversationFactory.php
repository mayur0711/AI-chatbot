<?php

namespace Database\Factories;

use App\Models\Chatbot;
use App\Models\Conversation;
use App\Models\Visitor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    protected $model = Conversation::class;

    public function definition(): array
    {
        return [
            'chatbot_id' => Chatbot::factory(),
            'visitor_id' => Visitor::factory(),
            'website_id' => null,
            'public_id' => (string) Str::ulid(),
            'status' => 'open',
            'page_url' => 'https://thevisiontech.com/',
            'started_at' => now('UTC'),
            'last_message_at' => now('UTC'),
        ];
    }
}
