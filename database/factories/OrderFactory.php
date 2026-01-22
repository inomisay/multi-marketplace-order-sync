<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Integration;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'integration_id' => Integration::factory(),
            'platform' => 'trendyol',
            'platform_order_number' => 'TR-' . $this->faker->numerify('#####'),
            'platform_shipment_id' => 'PKG-' . $this->faker->numerify('#####'),
            'customer_first_name' => $this->faker->firstName(),
            'customer_last_name' => $this->faker->lastName(),
            'total_price' => $this->faker->randomFloat(2, 50, 1000),
            'currency' => 'TRY',
            'platform_status' => $this->faker->randomElement([
                'Created',
                'Picking',
                'Invoiced',
                'Shipped',
                'Delivered',
            ]),
            'order_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'raw_data' => [
                'orderNumber' => 'TR-' . $this->faker->numerify('#####'),
                'status' => 'Shipped',
                'totalPrice' => $this->faker->randomFloat(2, 50, 1000),
            ],
        ];
    }

    public function shipped(): static
    {
        return $this->state(fn (array $attributes) => [
            'platform_status' => 'Shipped',
        ]);
    }

    public function delivered(): static
    {
        return $this->state(fn (array $attributes) => [
            'platform_status' => 'Delivered',
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'platform_status' => 'Cancelled',
        ]);
    }
}
