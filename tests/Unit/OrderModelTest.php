<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use App\Models\Order;
use App\Models\Integration;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;

class OrderModelTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_has_normalized_status_accessor()
    {
        $integration = Integration::factory()->create(['platform' => 'trendyol']);
        
        $order = Order::factory()->create([
            'integration_id' => $integration->id,
            'platform' => 'trendyol',
            'platform_status' => 'Shipped',
        ]);

        $this->assertEquals('shipped', $order->normalized_status);
    }

    #[Test]
    public function it_belongs_to_an_integration()
    {
        $integration = Integration::factory()->create();
        $order = Order::factory()->create(['integration_id' => $integration->id]);

        $this->assertInstanceOf(Integration::class, $order->integration);
        $this->assertEquals($integration->id, $order->integration->id);
    }

    #[Test]
    public function it_has_many_order_items()
    {
        $order = Order::factory()->create();
        $items = OrderItem::factory()->count(3)->create(['order_id' => $order->id]);

        $this->assertCount(3, $order->items);
        $this->assertInstanceOf(OrderItem::class, $order->items->first());
    }

    #[Test]
    public function it_casts_order_date_to_datetime()
    {
        $order = Order::factory()->create([
            'order_date' => '2026-01-20 10:30:00',
        ]);

        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $order->order_date);
    }

    #[Test]
    public function it_casts_raw_data_to_array()
    {
        $rawData = ['orderNumber' => '12345', 'status' => 'Shipped'];
        
        $order = Order::factory()->create([
            'raw_data' => $rawData,
        ]);

        $this->assertIsArray($order->raw_data);
        $this->assertEquals('12345', $order->raw_data['orderNumber']);
    }

    #[Test]
    public function it_appends_normalized_status_to_json()
    {
        $integration = Integration::factory()->create(['platform' => 'trendyol']);
        
        $order = Order::factory()->create([
            'integration_id' => $integration->id,
            'platform' => 'trendyol',
            'platform_status' => 'Picking',
        ]);

        $json = $order->toArray();

        $this->assertArrayHasKey('normalized_status', $json);
        $this->assertEquals('picking', $json['normalized_status']);
    }

    #[Test]
    public function it_stores_complete_order_information()
    {
        $integration = Integration::factory()->create();
        
        $order = Order::create([
            'integration_id' => $integration->id,
            'platform' => 'trendyol',
            'platform_order_number' => 'TR-12345',
            'platform_shipment_id' => 'SHIP-67890',
            'customer_first_name' => 'Ahmet',
            'customer_last_name' => 'Yılmaz',
            'total_price' => 299.99,
            'currency' => 'TRY',
            'platform_status' => 'Shipped',
            'order_date' => now(),
            'raw_data' => ['test' => 'data'],
        ]);

        $this->assertDatabaseHas('orders', [
            'platform_order_number' => 'TR-12345',
            'customer_first_name' => 'Ahmet',
            'total_price' => 299.99,
        ]);
    }
}
