<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use App\Models\Webhook;
use App\Models\Integration;
use App\Models\WebhookLog;
use Illuminate\Foundation\Testing\RefreshDatabase;

class WebhookModelTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_belongs_to_an_integration()
    {
        $integration = Integration::factory()->create();
        $webhook = Webhook::factory()->create(['integration_id' => $integration->id]);

        $this->assertInstanceOf(Integration::class, $webhook->integration);
        $this->assertEquals($integration->id, $webhook->integration->id);
    }

    #[Test]
    public function it_has_many_logs()
    {
        $webhook = Webhook::factory()->create();
        WebhookLog::factory()->count(3)->create(['webhook_id' => $webhook->id]);

        $this->assertCount(3, $webhook->logs);
    }

    #[Test]
    public function it_hides_sensitive_data_in_json()
    {
        $webhook = Webhook::factory()->create([
            'password' => 'secret-password',
            'api_key' => 'secret-api-key',
        ]);

        $json = $webhook->toArray();

        $this->assertArrayNotHasKey('password', $json);
        $this->assertArrayNotHasKey('api_key', $json);
    }

    #[Test]
    public function it_can_check_if_active()
    {
        $activeWebhook = Webhook::factory()->create(['status' => 'ACTIVE']);
        $passiveWebhook = Webhook::factory()->create(['status' => 'PASSIVE']);

        $this->assertTrue($activeWebhook->isActive());
        $this->assertFalse($passiveWebhook->isActive());
    }

    #[Test]
    public function it_can_check_if_should_notify_for_status()
    {
        $webhook = Webhook::factory()->create([
            'subscribed_statuses' => ['SHIPPED', 'DELIVERED', 'CANCELLED'],
        ]);

        $this->assertTrue($webhook->shouldNotify('SHIPPED'));
        $this->assertTrue($webhook->shouldNotify('DELIVERED'));
        $this->assertFalse($webhook->shouldNotify('CREATED'));
        $this->assertFalse($webhook->shouldNotify('PICKING'));
    }

    #[Test]
    public function it_casts_subscribed_statuses_to_array()
    {
        $statuses = ['SHIPPED', 'DELIVERED'];
        
        $webhook = Webhook::factory()->create([
            'subscribed_statuses' => $statuses,
        ]);

        $this->assertIsArray($webhook->subscribed_statuses);
        $this->assertEquals($statuses, $webhook->subscribed_statuses);
    }

    #[Test]
    public function it_tracks_retry_count_and_last_retry()
    {
        $webhook = Webhook::factory()->create([
            'retry_count' => 2,
            'last_retry_at' => now(),
        ]);

        $this->assertEquals(2, $webhook->retry_count);
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $webhook->last_retry_at);
    }
}
