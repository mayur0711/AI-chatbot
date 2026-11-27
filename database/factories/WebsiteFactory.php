<?php

namespace Database\Factories;

use App\Models\Chatbot;
use App\Models\Website;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Website>
 */
class WebsiteFactory extends Factory
{
    protected $model = Website::class;

    public function definition(): array
    {
        $host = fake()->unique()->domainName();

        return [
            'chatbot_id' => Chatbot::factory(),
            'name' => fake()->company(),
            'base_url' => "https://{$host}",
            'allowed_host' => $host,
            'is_active' => true,
            'include_patterns' => ['/'],
            'exclude_patterns' => ['/admin', '/team', '/leadership', '/careers', '/hr'],
            'crawl_frequency' => 'manual',
        ];
    }
}
