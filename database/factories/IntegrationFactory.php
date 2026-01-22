<?php

namespace Database\Factories;

use App\Models\Integration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class IntegrationFactory extends Factory
{
    protected $model = Integration::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => $this->faker->company() . ' Store',
            'platform' => 'trendyol',
            'credentials' => [
                'sellerId' => $this->faker->numerify('######'),
                'apiKey' => $this->faker->uuid(),
                'apiSecret' => $this->faker->sha256(),
            ],
            'status' => 'active',
            'last_sync_at' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }

    public function withLastSync(): static
    {
        return $this->state(fn (array $attributes) => [
            'last_sync_at' => now()->subHours(2),
        ]);
    }
}
