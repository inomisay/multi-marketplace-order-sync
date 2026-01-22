<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class FetchOrdersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:fetch {integration_id?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch orders from active integrations';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting order fetch...');

        $integrationId = $this->argument('integration_id');

        // If no integration_id provided, try to use from database or .env
        if (!$integrationId) {
            $query = \App\Models\Integration::where('status', 'active');
            $integrations = $query->get();

            if ($integrations->isEmpty()) {
                // Fall back to .env credentials for quick testing
                $this->info('No database integrations found. Using .env credentials for quick test...');
                return $this->fetchFromEnv();
            }
        } else {
            $integrations = \App\Models\Integration::where('id', $integrationId)->get();
            
            if ($integrations->isEmpty()) {
                $this->error("Integration not found with ID: {$integrationId}");
                return 1;
            }
        }

        // Fetch from database integrations
        foreach ($integrations as $integration) {
            $this->info("Fetching orders for Integration ID: {$integration->id} ({$integration->name})");

            try {
                $service = \App\Services\Integrations\IntegrationFactory::create($integration);

                $startDate = $integration->last_sync_at ? $integration->last_sync_at->subHours(2) : now()->subDays(14);
                $endDate = now();

                $service->fetchOrders($startDate, $endDate);

                $this->info("Successfully fetched orders for Integration ID: {$integration->id}");
            } catch (\Exception $e) {
                $this->error("Failed to fetch orders for Integration ID: {$integration->id}. Error: " . $e->getMessage());
                \Illuminate\Support\Facades\Log::error("Order Fetch Error: " . $e);
            }
        }

        $this->info('Order fetch completed.');
    }

    /**
     * Fetch orders using .env credentials for quick testing
     */
    private function fetchFromEnv()
    {
        $supplierId = config('services.trendyol.supplier_id') ?? env('TRENDYOL_SUPPLIER_ID');
        $apiKey = config('services.trendyol.api_key') ?? env('TRENDYOL_API_KEY');
        $apiSecret = config('services.trendyol.api_secret') ?? env('TRENDYOL_API_SECRET');

        if (!$supplierId || !$apiKey || !$apiSecret) {
            $this->error('Trendyol credentials not configured in .env or config/services.php');
            return 1;
        }

        // Create a temporary integration model for the service
        $integration = new \App\Models\Integration([
            'id' => 0,
            'name' => 'Quick Test (from .env)',
            'platform' => 'trendyol',
            'credentials' => [
                'sellerId' => $supplierId,
                'apiKey' => $apiKey,
                'apiSecret' => $apiSecret,
            ],
        ]);

        try {
            $this->info("Fetching orders using .env credentials (Seller ID: {$supplierId})");

            $service = \App\Services\Integrations\IntegrationFactory::create($integration);
            $startDate = now()->subDays(14);
            $endDate = now();

            $service->fetchOrders($startDate, $endDate);

            $this->info('✓ Orders fetched successfully from .env credentials!');
            $this->info('Next: Add this integration to the database for persistent multi-tenant support.');
            return 0;
        } catch (\Exception $e) {
            $this->error("Failed to fetch orders: " . $e->getMessage());
            \Illuminate\Support\Facades\Log::error("Order Fetch Error: " . $e);
            return 1;
        }
    }}