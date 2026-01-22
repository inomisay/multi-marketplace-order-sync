<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use App\Models\Integration;
use App\Models\Webhook;
use App\Models\Order;
use App\Services\WebhookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

class WebhookServiceTest extends TestCase
{
    use RefreshDatabase;

    protected WebhookService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new WebhookService();
    }

    #[Test]
    public function it_creates_webhook_for_integration()
    {
        $integration = Integration::factory()->create();

        $webhookData = [
            'url' => 'https://example.com/webhook',
            'authentication_type' => 'BASIC_AUTHENTICATION',
            'username' => 'user',
            'password' => 'pass',
            'subscribed_statuses' => ['SHIPPED', 'DELIVERED'],
            'status' => 'ACTIVE',
        ];

        $webhook = $this->service->createWebhook($integration, $webhookData);

        $this->assertInstanceOf(Webhook::class, $webhook);
        $this->assertEquals($integration->id, $webhook->integration_id);
        $this->assertEquals('https://example.com/webhook', $webhook->url);
        $this->assertDatabaseHas('webhooks', [
            'integration_id' => $integration->id,
            'url' => 'https://example.com/webhook',
        ]);
    }

    #[Test]
    public function it_prevents_creating_more_than_15_webhooks()
    {
        $integration = Integration::factory()->create();
        
        // Create 15 webhooks
        Webhook::factory()->count(15)->create(['integration_id' => $integration->id]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Maximum 15 webhooks allowed per integration');

        $this->service->createWebhook($integration, [
            'url' => 'https://example.com/webhook',
            'subscribed_statuses' => ['SHIPPED'],
            'status' => 'ACTIVE',
        ]);
    }

    #[Test]
    public function it_validates_forbidden_urls()
    {
        $integration = Integration::factory()->create();

        $forbiddenUrls = [
            'https://trendyol.com/webhook',
            'https://api.trendyol.com/hook',
            'https://dolap.com/webhook',
            'http://localhost:3000/webhook',
        ];

        foreach ($forbiddenUrls as $url) {
            try {
                $this->service->createWebhook($integration, [
                    'url' => $url,
                    'subscribed_statuses' => ['SHIPPED'],
                    'status' => 'ACTIVE',
                ]);
                $this->fail("Expected exception for URL: {$url}");
            } catch (\Exception $e) {
                $this->assertStringContainsString('cannot contain', $e->getMessage());
            }
        }
    }

    #[Test]
    public function it_updates_webhook()
    {
        $webhook = Webhook::factory()->create([
            'url' => 'https://example.com/old-webhook',
        ]);

        $updatedWebhook = $this->service->updateWebhook($webhook, [
            'url' => 'https://example.com/new-webhook',
        ]);

        $this->assertEquals('https://example.com/new-webhook', $updatedWebhook->url);
        $this->assertDatabaseHas('webhooks', [
            'id' => $webhook->id,
            'url' => 'https://example.com/new-webhook',
        ]);
    }

    #[Test]
    public function it_sends_webhook_notification_for_subscribed_status()
    {
        Http::fake([
            'example.com/*' => Http::response(['success' => true], 200),
        ]);

        $integration = Integration::factory()->create([
            'credentials' => ['sellerId' => '123456'],
        ]);

        $webhook = Webhook::factory()->create([
            'integration_id' => $integration->id,
            'url' => 'https://example.com/webhook',
            'status' => 'ACTIVE',
            'subscribed_statuses' => ['SHIPPED', 'DELIVERED'],
            'authentication_type' => 'NONE',
        ]);

        $order = Order::factory()->create([
            'integration_id' => $integration->id,
            'platform_status' => 'Shipped',
            'platform_order_number' => 'TR-12345',
        ]);

        $this->service->notifyWebhooks($order);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://example.com/webhook' &&
                   $request['eventType'] === 'SHIPPED' &&
                   $request['orderNumber'] === 'TR-12345';
        });
    }

    #[Test]
    public function it_does_not_send_webhook_for_unsubscribed_status()
    {
        Http::fake();

        $integration = Integration::factory()->create();

        $webhook = Webhook::factory()->create([
            'integration_id' => $integration->id,
            'url' => 'https://example.com/webhook',
            'status' => 'ACTIVE',
            'subscribed_statuses' => ['DELIVERED'], // Not subscribed to SHIPPED
        ]);

        $order = Order::factory()->create([
            'integration_id' => $integration->id,
            'platform_status' => 'Shipped',
        ]);

        $this->service->notifyWebhooks($order);

        Http::assertNothingSent();
    }

    #[Test]
    public function it_does_not_send_webhook_for_passive_webhooks()
    {
        Http::fake();

        $integration = Integration::factory()->create();

        $webhook = Webhook::factory()->create([
            'integration_id' => $integration->id,
            'status' => 'PASSIVE', // Webhook is inactive
            'subscribed_statuses' => ['SHIPPED'],
        ]);

        $order = Order::factory()->create([
            'integration_id' => $integration->id,
            'platform_status' => 'Shipped',
        ]);

        $this->service->notifyWebhooks($order);

        Http::assertNothingSent();
    }

    #[Test]
    public function it_sends_webhook_with_basic_authentication()
    {
        Http::fake([
            'example.com/*' => Http::response(['success' => true], 200),
        ]);

        $integration = Integration::factory()->create([
            'credentials' => ['sellerId' => '123456'],
        ]);

        $webhook = Webhook::factory()->create([
            'integration_id' => $integration->id,
            'url' => 'https://example.com/webhook',
            'status' => 'ACTIVE',
            'subscribed_statuses' => ['SHIPPED'],
            'authentication_type' => 'BASIC_AUTHENTICATION',
            'username' => 'testuser',
            'password' => 'testpass',
        ]);

        $order = Order::factory()->create([
            'integration_id' => $integration->id,
            'platform_status' => 'Shipped',
        ]);

        $this->service->notifyWebhooks($order);

        Http::assertSent(function ($request) {
            return $request->hasHeader('Authorization');
        });
    }

    #[Test]
    public function it_sends_webhook_with_api_key_authentication()
    {
        Http::fake([
            'example.com/*' => Http::response(['success' => true], 200),
        ]);

        $integration = Integration::factory()->create([
            'credentials' => ['sellerId' => '123456'],
        ]);

        $webhook = Webhook::factory()->create([
            'integration_id' => $integration->id,
            'url' => 'https://example.com/webhook',
            'status' => 'ACTIVE',
            'subscribed_statuses' => ['SHIPPED'],
            'authentication_type' => 'API_KEY',
            'api_key' => 'test-api-key-123',
        ]);

        $order = Order::factory()->create([
            'integration_id' => $integration->id,
            'platform_status' => 'Shipped',
        ]);

        $this->service->notifyWebhooks($order);

        Http::assertSent(function ($request) {
            return $request->hasHeader('x-api-key') &&
                   $request->header('x-api-key')[0] === 'test-api-key-123';
        });
    }

    #[Test]
    public function it_increments_retry_count_on_failure()
    {
        Http::fake([
            'example.com/*' => Http::response(['error' => 'Server error'], 500),
        ]);

        $integration = Integration::factory()->create([
            'credentials' => ['sellerId' => '123456'],
        ]);

        $webhook = Webhook::factory()->create([
            'integration_id' => $integration->id,
            'url' => 'https://example.com/webhook',
            'status' => 'ACTIVE',
            'subscribed_statuses' => ['SHIPPED'],
            'retry_count' => 0,
        ]);

        $order = Order::factory()->create([
            'integration_id' => $integration->id,
            'platform_status' => 'Shipped',
        ]);

        $this->service->notifyWebhooks($order);

        $webhook->refresh();
        $this->assertEquals(1, $webhook->retry_count);
        $this->assertNotNull($webhook->last_retry_at);
    }

    #[Test]
    public function it_deactivates_webhook_after_three_failures()
    {
        Http::fake([
            'example.com/*' => Http::response(['error' => 'Server error'], 500),
        ]);

        $integration = Integration::factory()->create([
            'credentials' => ['sellerId' => '123456'],
        ]);

        $webhook = Webhook::factory()->create([
            'integration_id' => $integration->id,
            'url' => 'https://example.com/webhook',
            'status' => 'ACTIVE',
            'subscribed_statuses' => ['SHIPPED'],
            'retry_count' => 2, // Already failed twice
        ]);

        $order = Order::factory()->create([
            'integration_id' => $integration->id,
            'platform_status' => 'Shipped',
        ]);

        $this->service->notifyWebhooks($order);

        $webhook->refresh();
        $this->assertEquals(3, $webhook->retry_count);
        $this->assertEquals('PASSIVE', $webhook->status);
    }

    #[Test]
    public function it_resets_retry_count_on_success()
    {
        Http::fake([
            'example.com/*' => Http::response(['success' => true], 200),
        ]);

        $integration = Integration::factory()->create([
            'credentials' => ['sellerId' => '123456'],
        ]);

        $webhook = Webhook::factory()->create([
            'integration_id' => $integration->id,
            'url' => 'https://example.com/webhook',
            'status' => 'ACTIVE',
            'subscribed_statuses' => ['SHIPPED'],
            'retry_count' => 2,
        ]);

        $order = Order::factory()->create([
            'integration_id' => $integration->id,
            'platform_status' => 'Shipped',
        ]);

        $this->service->notifyWebhooks($order);

        $webhook->refresh();
        $this->assertEquals(0, $webhook->retry_count);
    }

    #[Test]
    public function it_logs_webhook_calls()
    {
        Http::fake([
            'example.com/*' => Http::response(['success' => true], 200),
        ]);

        $integration = Integration::factory()->create([
            'credentials' => ['sellerId' => '123456'],
        ]);

        $webhook = Webhook::factory()->create([
            'integration_id' => $integration->id,
            'url' => 'https://example.com/webhook',
            'status' => 'ACTIVE',
            'subscribed_statuses' => ['SHIPPED'],
        ]);

        $order = Order::factory()->create([
            'integration_id' => $integration->id,
            'platform_status' => 'Shipped',
        ]);

        $this->service->notifyWebhooks($order);

        $this->assertDatabaseHas('webhook_logs', [
            'webhook_id' => $webhook->id,
            'order_id' => $order->id,
            'event_type' => 'SHIPPED',
            'response_code' => 200,
            'success' => true,
        ]);
    }
}
