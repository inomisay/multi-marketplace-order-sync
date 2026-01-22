<?php

namespace Database\Factories;

use App\Models\WebhookLog;
use App\Models\Webhook;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

class WebhookLogFactory extends Factory
{
    protected $model = WebhookLog::class;

    public function definition(): array
    {
        return [
            'webhook_id' => Webhook::factory(),
            'order_id' => Order::factory(),
            'event_type' => $this->faker->randomElement(['SHIPPED', 'DELIVERED', 'CANCELLED']),
            'request_body' => json_encode([
                'eventType' => 'SHIPPED',
                'orderNumber' => 'TR-12345',
            ]),
            'response_code' => 200,
            'response_body' => json_encode(['success' => true]),
            'success' => true,
        ];
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'response_code' => 500,
            'response_body' => json_encode(['error' => 'Server error']),
            'success' => false,
        ]);
    }
}
