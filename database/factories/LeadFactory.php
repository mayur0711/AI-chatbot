<?php

namespace Database\Factories;

use App\Models\Chatbot;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    protected $model = Lead::class;

    public function definition(): array
    {
        return [
            'chatbot_id' => Chatbot::factory(),
            'conversation_id' => null,
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'interested_service' => 'Shopify Website Development',
            'requirements' => fake()->paragraph(),
            'consent_accepted' => true,
            'consent_text' => 'I consent to The Vision Tech using my details to respond to this enquiry.',
            'consent_version' => 'v1',
            'consented_at' => now('UTC'),
            'status' => 'new',
            'source' => 'widget',
        ];
    }
}
