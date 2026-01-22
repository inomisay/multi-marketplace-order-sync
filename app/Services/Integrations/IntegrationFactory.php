<?php

namespace App\Services\Integrations;

use App\Models\Integration;
use InvalidArgumentException;

class IntegrationFactory
{
    public static function create(Integration $integration): IntegrationInterface
    {
        switch ($integration->platform) {
            case 'trendyol':
                return new TrendyolIntegrationService($integration);
            // Case for future integrations:
            // case 'hepsiburada':
            //     return new HepsiburadaIntegrationService($integration);
            default:
                throw new InvalidArgumentException("Unsupported platform: {$integration->platform}");
        }
    }
}
