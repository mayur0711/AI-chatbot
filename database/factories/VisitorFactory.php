<?php

namespace Database\Factories;

use App\Models\Chatbot;
use App\Models\Visitor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Visitor>
 */
class VisitorFactory extends Factory
{
    protected $model = Visitor::class;

    public function definition(): array
    {
        return [
            'chatbot_id' => Chatbot::factory(),
            'visitor_token_hash' => hash('sha256', Str::random(40)),
            'first_seen_at' => now('UTC'),
            'last_seen_at' => now('UTC'),
            'expires_at' => now('UTC')->addDays(30),
        ];
    }
}
