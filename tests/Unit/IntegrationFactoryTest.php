<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Integration;
use App\Services\Integrations\IntegrationFactory;
use App\Services\Integrations\TrendyolIntegrationService;
use InvalidArgumentException;
use Illuminate\Foundation\Testing\RefreshDatabase;

class IntegrationFactoryTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_creates_trendyol_service_for_trendyol_integration()
    {
        $integration = Integration::factory()->create([
            'platform' => 'trendyol',
            'credentials' => [
                'sellerId' => '123456',
                'apiKey' => 'test-key',
                'apiSecret' => 'test-secret',
            ],
        ]);

        $service = IntegrationFactory::create($integration);

        $this->assertInstanceOf(TrendyolIntegrationService::class, $service);
    }

    #[Test]
    public function it_throws_exception_for_unsupported_platform()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported platform: unsupported_platform');

        $integration = Integration::factory()->create([
            'platform' => 'unsupported_platform',
        ]);

        IntegrationFactory::create($integration);
    }

    #[Test]
    public function it_can_be_extended_for_future_platforms()
    {
        // This test documents the expected behavior when adding new platforms
        // New platforms should follow the same pattern:
        // 1. Create service class implementing IntegrationInterface
        // 2. Add case to factory switch statement
        
        $integration = Integration::factory()->create([
            'platform' => 'hepsiburada',
        ]);

        // This will throw exception until HepsiburadaIntegrationService is implemented
        $this->expectException(InvalidArgumentException::class);
        IntegrationFactory::create($integration);
    }
}
