<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use App\Models\Order;
use App\Models\Integration;
use Illuminate\Foundation\Testing\RefreshDatabase;

class OrderControllerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_list_orders_as_json()
    {
        $integration = Integration::factory()->create();
        Order::factory()->count(5)->create(['integration_id' => $integration->id]);

        $response = $this->getJson('/api/orders');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'data' => [
                        '*' => [
                            'id',
                            'platform',
                            'platform_order_number',
                            'customer_first_name',
                            'customer_last_name',
                            'total_price',
                            'platform_status',
                            'normalized_status',
                        ]
                    ],
                    'current_page',
                    'total',
                ]
            ]);
    }

    #[Test]
    public function it_can_search_orders_by_customer_name()
    {
        $integration = Integration::factory()->create();
        
        Order::factory()->create([
            'integration_id' => $integration->id,
            'customer_first_name' => 'Ahmet',
            'customer_last_name' => 'Yılmaz',
        ]);

        Order::factory()->create([
            'integration_id' => $integration->id,
            'customer_first_name' => 'Mehmet',
            'customer_last_name' => 'Demir',
        ]);

        $response = $this->getJson('/api/orders?search=Ahmet');

        $response->assertStatus(200);
        $data = $response->json('data.data');
        
        $this->assertCount(1, $data);
        $this->assertEquals('Ahmet', $data[0]['customer_first_name']);
    }

    #[Test]
    public function it_can_search_orders_by_order_number()
    {
        $integration = Integration::factory()->create();
        
        Order::factory()->create([
            'integration_id' => $integration->id,
            'platform_order_number' => 'TR-12345',
        ]);

        Order::factory()->create([
            'integration_id' => $integration->id,
            'platform_order_number' => 'TR-67890',
        ]);

        $response = $this->getJson('/api/orders?search=12345');

        $response->assertStatus(200);
        $data = $response->json('data.data');
        
        $this->assertCount(1, $data);
        $this->assertEquals('TR-12345', $data[0]['platform_order_number']);
    }

    #[Test]
    public function it_can_filter_orders_by_platform()
    {
        $integration = Integration::factory()->create();
        
        Order::factory()->count(3)->create([
            'integration_id' => $integration->id,
            'platform' => 'trendyol',
        ]);

        Order::factory()->create([
            'integration_id' => $integration->id,
            'platform' => 'hepsiburada',
        ]);

        $response = $this->getJson('/api/orders?platform=trendyol');

        $response->assertStatus(200);
        $data = $response->json('data.data');
        
        $this->assertCount(3, $data);
        $this->assertTrue(collect($data)->every(fn($order) => $order['platform'] === 'trendyol'));
    }

    #[Test]
    public function it_can_filter_orders_by_status()
    {
        $integration = Integration::factory()->create(['platform' => 'trendyol']);
        
        Order::factory()->count(2)->create([
            'integration_id' => $integration->id,
            'platform' => 'trendyol',
            'platform_status' => 'Shipped',
        ]);

        Order::factory()->create([
            'integration_id' => $integration->id,
            'platform' => 'trendyol',
            'platform_status' => 'Delivered',
        ]);

        $response = $this->getJson('/api/orders?status=Shipped');

        $response->assertStatus(200);
        $data = $response->json('data.data');
        
        $this->assertCount(2, $data);
    }

    #[Test]
    public function it_can_filter_orders_by_date()
    {
        $integration = Integration::factory()->create();
        
        Order::factory()->create([
            'integration_id' => $integration->id,
            'order_date' => '2026-01-20 10:00:00',
        ]);

        Order::factory()->create([
            'integration_id' => $integration->id,
            'order_date' => '2026-01-21 10:00:00',
        ]);

        $response = $this->getJson('/api/orders?date=2026-01-20');

        $response->assertStatus(200);
        $data = $response->json('data.data');
        
        $this->assertCount(1, $data);
    }

    #[Test]
    public function it_paginates_orders()
    {
        $integration = Integration::factory()->create();
        Order::factory()->count(25)->create(['integration_id' => $integration->id]);

        $response = $this->getJson('/api/orders');

        $response->assertStatus(200);
        
        $this->assertEquals(10, count($response->json('data.data')));
        $this->assertEquals(25, $response->json('data.total'));
    }

    #[Test]
    public function it_includes_normalized_status_in_response()
    {
        $integration = Integration::factory()->create(['platform' => 'trendyol']);
        
        Order::factory()->create([
            'integration_id' => $integration->id,
            'platform' => 'trendyol',
            'platform_status' => 'Shipped',
        ]);

        $response = $this->getJson('/api/orders');

        $response->assertStatus(200);
        $data = $response->json('data.data.0');
        
        $this->assertArrayHasKey('normalized_status', $data);
        $this->assertEquals('shipped', $data['normalized_status']);
    }

    #[Test]
    public function it_orders_by_latest_order_date()
    {
        $integration = Integration::factory()->create();
        
        $oldOrder = Order::factory()->create([
            'integration_id' => $integration->id,
            'order_date' => '2026-01-15 10:00:00',
        ]);

        $newOrder = Order::factory()->create([
            'integration_id' => $integration->id,
            'order_date' => '2026-01-20 10:00:00',
        ]);

        $response = $this->getJson('/api/orders');

        $response->assertStatus(200);
        $data = $response->json('data.data');
        
        $this->assertEquals($newOrder->id, $data[0]['id']);
        $this->assertEquals($oldOrder->id, $data[1]['id']);
    }
}
