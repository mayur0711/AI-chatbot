<?php

namespace Database\Factories;

use App\Models\Chatbot;
use App\Models\KnowledgeSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KnowledgeSource>
 */
class KnowledgeSourceFactory extends Factory
{
    protected $model = KnowledgeSource::class;

    public function definition(): array
    {
        return [
            'chatbot_id' => Chatbot::factory(),
            'website_id' => null,
            'type' => 'document',
            'title' => fake()->sentence(4),
            'category' => 'services',
            'status' => 'draft',
            'checksum' => hash('sha256', fake()->unique()->uuid()),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => 'approved',
            'reviewed_at' => now('UTC'),
        ]);
    }
}
