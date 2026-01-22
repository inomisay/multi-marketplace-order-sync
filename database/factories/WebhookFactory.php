<?php

namespace Database\Factories;

use App\Models\Webhook;
use App\Models\Integration;
use Illuminate\Database\Eloquent\Factories\Factory;

class WebhookFactory extends Factory
{
    protected $model = Webhook::class;

    public function definition(): array
    {
        return [
            'integration_id' => Integration::factory(),
            'url' => $this->faker->url(),
            'authentication_type' => $this->faker->randomElement(['NONE', 'BASIC_AUTHENTICATION', 'API_KEY']),
            'username' => $this->faker->userName(),
            'password' => $this->faker->password(),
            'api_key' => $this->faker->uuid(),
            'status' => 'ACTIVE',
            'subscribed_statuses' => ['SHIPPED', 'DELIVERED', 'CANCELLED'],
            'retry_count' => 0,
            'last_retry_at' => null,
        ];
    }

    public function passive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'PASSIVE',
        ]);
    }

    public function withRetries(int $count = 1): static
    {
        return $this->state(fn (array $attributes) => [
            'retry_count' => $count,
            'last_retry_at' => now()->subMinutes(5),
        ]);
    }

    public function basicAuth(): static
    {
        return $this->state(fn (array $attributes) => [
            'authentication_type' => 'BASIC_AUTHENTICATION',
            'username' => $this->faker->userName(),
            'password' => $this->faker->password(),
        ]);
    }

    public function apiKey(): static
    {
        return $this->state(fn (array $attributes) => [
            'authentication_type' => 'API_KEY',
            'api_key' => $this->faker->uuid(),
        ]);
    }
}
