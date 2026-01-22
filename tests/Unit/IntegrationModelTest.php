<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Integration;
use App\Models\User;
use App\Models\Order;
use App\Models\Webhook;
use Illuminate\Foundation\Testing\RefreshDatabase;

class IntegrationModelTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_encrypts_credentials()
    {
        $credentials = [
            'sellerId' => '123456',
            'apiKey' => 'secret-key',
            'apiSecret' => 'secret-value',
        ];

        $integration = Integration::factory()->create([
            'credentials' => $credentials,
        ]);

        // Raw database value should be encrypted
        $rawValue = \DB::table('integrations')
            ->where('id', $integration->id)
            ->value('credentials');

        $this->assertNotEquals(json_encode($credentials), $rawValue);
        
        // But the model should decrypt it automatically
        $this->assertEquals($credentials, $integration->credentials);
    }

    #[Test]
    public function it_hides_credentials_in_json()
    {
        $integration = Integration::factory()->create([
            'credentials' => [
                'sellerId' => '123456',
                'apiKey' => 'secret-key',
                'apiSecret' => 'secret-value',
            ],
        ]);

        $json = $integration->toArray();

        $this->assertArrayNotHasKey('credentials', $json);
    }

    #[Test]
    public function it_belongs_to_a_user()
    {
        $user = User::factory()->create();
        $integration = Integration::factory()->create(['user_id' => $user->id]);

        $this->assertInstanceOf(User::class, $integration->user);
        $this->assertEquals($user->id, $integration->user->id);
    }

    #[Test]
    public function it_has_many_orders()
    {
        $integration = Integration::factory()->create();
        Order::factory()->count(5)->create(['integration_id' => $integration->id]);

        $this->assertCount(5, $integration->orders);
    }

    #[Test]
    public function it_has_many_webhooks()
    {
        $integration = Integration::factory()->create();
        Webhook::factory()->count(3)->create(['integration_id' => $integration->id]);

        $this->assertCount(3, $integration->webhooks);
    }

    #[Test]
    public function it_tracks_last_sync_time()
    {
        $integration = Integration::factory()->create([
            'last_sync_at' => null,
        ]);

        $this->assertNull($integration->last_sync_at);

        $integration->update(['last_sync_at' => now()]);
        $integration->refresh();

        $this->assertNotNull($integration->last_sync_at);
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $integration->last_sync_at);
    }

    #[Test]
    public function it_can_be_activated_or_deactivated()
    {
        $integration = Integration::factory()->create(['status' => 'active']);
        $this->assertEquals('active', $integration->status);

        $integration->update(['status' => 'inactive']);
        $this->assertEquals('inactive', $integration->status);
    }
}
