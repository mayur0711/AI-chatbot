<?php

namespace Database\Factories;

use App\Models\Chatbot;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Chatbot>
 */
class ChatbotFactory extends Factory
{
    protected $model = Chatbot::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true).' Assistant';

        return [
            'public_id' => 'cb_'.Str::lower(Str::ulid()->toBase32()),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::random(4),
            'description' => fake()->sentence(),
            'is_active' => true,
            'is_default' => false,
        ];
    }

    public function defaultBot(): static
    {
        return $this->state(fn () => ['is_default' => true]);
    }
}
