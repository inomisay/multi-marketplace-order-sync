<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use App\Models\Integration;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

class FetchOrdersCommandTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_fetches_orders_from_active_integrations()
    {
        Http::fake([
            '*/integration/order/*' => Http::response([
                'content' => [
                    [
                        'orderNumber' => 'TR-12345',
                        'id' => 'PKG-123',
                        'status' => 'Shipped',
                        'totalPrice' => 299.99,
                        'currencyCode' => 'TRY',
                        'customerFirstName' => 'Ahmet',
                        'customerLastName' => 'Yılmaz',
                        'orderDate' => now()->timestamp * 1000,
                        'lines' => [],
                    ],
                ],
            ], 200),
        ]);

        $integration = Integration::factory()->create([
            'platform' => 'trendyol',
            'status' => 'active',
            'credentials' => [
                'sellerId' => '123456',
                'apiKey' => 'test-key',
                'apiSecret' => 'test-secret',
            ],
        ]);

        $this->artisan('orders:fetch')
            ->expectsOutput('Starting order fetch...')
            ->expectsOutput("Fetching orders for Integration ID: {$integration->id} ({$integration->name})")
            ->expectsOutput("Successfully fetched orders for Integration ID: {$integration->id}")
            ->expectsOutput('Order fetch completed.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('orders', [
            'integration_id' => $integration->id,
            'platform_order_number' => 'TR-12345',
            'platform_status' => 'Shipped',
        ]);
    }

    #[Test]
    public function it_fetches_orders_for_specific_integration()
    {
        Http::fake([
            '*/integration/order/*' => Http::response([
                'content' => [
                    [
                        'orderNumber' => 'TR-12345',
                        'id' => 'PKG-123',
                        'status' => 'Shipped',
                        'totalPrice' => 299.99,
                        'currencyCode' => 'TRY',
                        'customerFirstName' => 'Ahmet',
                        'customerLastName' => 'Yılmaz',
                        'orderDate' => now()->timestamp * 1000,
                        'lines' => [],
                    ],
                ],
            ], 200),
        ]);

        $integration1 = Integration::factory()->create(['status' => 'active']);
        $integration2 = Integration::factory()->create(['status' => 'active']);

        $this->artisan('orders:fetch', ['integration_id' => $integration1->id])
            ->expectsOutput("Fetching orders for Integration ID: {$integration1->id} ({$integration1->name})")
            ->assertExitCode(0);

        // Only integration1 should have orders
        $this->assertDatabaseHas('orders', [
            'integration_id' => $integration1->id,
        ]);

        $this->assertDatabaseMissing('orders', [
            'integration_id' => $integration2->id,
        ]);
    }

    #[Test]
    public function it_skips_inactive_integrations()
    {
        Http::fake();

        Integration::factory()->create(['status' => 'inactive']);
        Integration::factory()->create(['status' => 'inactive']);

        $this->artisan('orders:fetch')
            ->expectsOutput('Starting order fetch...')
            ->expectsOutput('Order fetch completed.')
            ->assertExitCode(0);

        Http::assertNothingSent();
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function it_handles_api_errors_gracefully()
    {
        Http::fake([
            '*/integration/order/*' => Http::response(['error' => 'Unauthorized'], 401),
        ]);

        $integration = Integration::factory()->create([
            'platform' => 'trendyol',
            'status' => 'active',
            'credentials' => [
                'sellerId' => '123456',
                'apiKey' => 'invalid-key',
                'apiSecret' => 'invalid-secret',
            ],
        ]);

        $this->artisan('orders:fetch')
            ->expectsOutput('Starting order fetch...')
            ->expectsOutput("Fetching orders for Integration ID: {$integration->id} ({$integration->name})")
            ->expectsOutput("Failed to fetch orders for Integration ID: {$integration->id}. Error: Trendyol API error")
            ->expectsOutput('Order fetch completed.')
            ->assertExitCode(0);
    }

    #[Test]
    public function it_continues_processing_after_one_integration_fails()
    {
        Http::fake([
            '*/integration/order/sellers/123456/*' => Http::response(['error' => 'Error'], 500),
            '*/integration/order/sellers/789012/*' => Http::response([
                'content' => [
                    [
                        'orderNumber' => 'TR-67890',
                        'id' => 'PKG-456',
                        'status' => 'Delivered',
                        'totalPrice' => 199.99,
                        'currencyCode' => 'TRY',
                        'customerFirstName' => 'Mehmet',
                        'customerLastName' => 'Demir',
                        'orderDate' => now()->timestamp * 1000,
                        'lines' => [],
                    ],
                ],
            ], 200),
        ]);

        $integration1 = Integration::factory()->create([
            'platform' => 'trendyol',
            'status' => 'active',
            'credentials' => [
                'sellerId' => '123456',
                'apiKey' => 'test-key',
                'apiSecret' => 'test-secret',
            ],
        ]);

        $integration2 = Integration::factory()->create([
            'platform' => 'trendyol',
            'status' => 'active',
            'credentials' => [
                'sellerId' => '789012',
                'apiKey' => 'test-key',
                'apiSecret' => 'test-secret',
            ],
        ]);

        $this->artisan('orders:fetch')
            ->assertExitCode(0);

        // Integration2 should still have orders despite integration1 failing
        $this->assertDatabaseHas('orders', [
            'integration_id' => $integration2->id,
            'platform_order_number' => 'TR-67890',
        ]);
    }

    #[Test]
    public function it_updates_last_sync_timestamp()
    {
        Http::fake([
            '*/integration/order/*' => Http::response([
                'content' => [],
            ], 200),
        ]);

        $integration = Integration::factory()->create([
            'platform' => 'trendyol',
            'status' => 'active',
            'last_sync_at' => null,
            'credentials' => [
                'sellerId' => '123456',
                'apiKey' => 'test-key',
                'apiSecret' => 'test-secret',
            ],
        ]);

        $this->assertNull($integration->last_sync_at);

        $this->artisan('orders:fetch')->assertExitCode(0);

        $integration->refresh();
        $this->assertNotNull($integration->last_sync_at);
    }

    #[Test]
    public function it_prevents_duplicate_orders()
    {
        Http::fake([
            '*/integration/order/*' => Http::response([
                'content' => [
                    [
                        'orderNumber' => 'TR-12345',
                        'id' => 'PKG-123',
                        'status' => 'Shipped',
                        'totalPrice' => 299.99,
                        'currencyCode' => 'TRY',
                        'customerFirstName' => 'Ahmet',
                        'customerLastName' => 'Yılmaz',
                        'orderDate' => now()->timestamp * 1000,
                        'lines' => [],
                    ],
                ],
            ], 200),
        ]);

        $integration = Integration::factory()->create([
            'platform' => 'trendyol',
            'status' => 'active',
            'credentials' => [
                'sellerId' => '123456',
                'apiKey' => 'test-key',
                'apiSecret' => 'test-secret',
            ],
        ]);

        // Run command twice
        $this->artisan('orders:fetch')->assertExitCode(0);
        $this->artisan('orders:fetch')->assertExitCode(0);

        // Should still have only one order
        $this->assertDatabaseCount('orders', 1);
    }

    #[Test]
    public function it_shows_error_when_integration_not_found()
    {
        $this->artisan('orders:fetch', ['integration_id' => 99999])
            ->expectsOutput('Integration not found with ID: 99999')
            ->assertExitCode(1);
    }

    #[Test]
    public function it_falls_back_to_env_credentials_when_no_integrations_exist()
    {
        config([
            'services.trendyol.supplier_id' => '123456',
            'services.trendyol.api_key' => 'test-key',
            'services.trendyol.api_secret' => 'test-secret',
        ]);

        Http::fake([
            '*/integration/order/*' => Http::response([
                'content' => [],
            ], 200),
        ]);

        $this->artisan('orders:fetch')
            ->expectsOutput('No database integrations found. Using .env credentials for quick test...')
            ->expectsOutput('Fetching orders using .env credentials (Seller ID: 123456)')
            ->assertExitCode(0);
    }
}
