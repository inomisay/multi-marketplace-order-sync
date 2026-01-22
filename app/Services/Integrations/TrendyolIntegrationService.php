<?php

namespace App\Services\Integrations;

use App\Models\Integration;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TrendyolIntegrationService implements IntegrationInterface
{
    protected $integration;
    protected $baseUrl;

    public function __construct(Integration $integration)
    {
        $this->integration = $integration;
        // Read base URL from services config (env-driven); no hardcoded fallback
        $this->baseUrl = rtrim(config('services.trendyol.base_url'), '/');
    }

    public function fetchOrders($startDate, $endDate)
    {
        $credentials = $this->integration->credentials;
        $sellerId = $credentials['sellerId'];
        $apiKey = $credentials['apiKey'];
        $apiSecret = $credentials['apiSecret'];

        $page = 0;
        $size = 50;

        $http = Http::withBasicAuth($apiKey, $apiSecret)
            ->withHeaders([
                // Dummy API expects seller-based User-Agent like in the Postman collection
                'User-Agent' => $sellerId . ' - SelfIntegration',
            ]);

        // Dummy endpoint may use self-signed cert; disable verification only for that host
        if (str_contains($this->baseUrl, 'trendyol.borao.dev')) {
            $http = $http->withoutVerifying();
        }

        do {
            $response = $http->get("{$this->baseUrl}/integration/order/sellers/{$sellerId}/orders", [
                'startDate' => $startDate->timestamp * 1000,
                'endDate' => $endDate->timestamp * 1000,
                'page' => $page,
                'size' => $size,
                'orderByField' => 'PackageLastModifiedDate',
                'orderByDirection' => 'DESC',
            ]);

            if ($response->failed()) {
                Log::error("Trendyol API Error for Integration {$this->integration->id}: " . $response->body());
                return;
            }

            $orders = $response->json('content', []);

            foreach ($orders as $orderData) {
                $this->processOrder($orderData);
            }

            $page++;
        } while (!empty($orders));

        $this->integration->update(['last_sync_at' => now()]);
    }

    protected function processOrder($data)
    {
        // Mapping below follows the Postman payload you shared (orderNumber, customer names, totalPrice, lines[], packageHistories, etc.).

        $orderNumber = $data['orderNumber'];
        Order::updateOrCreate(
            [
                'integration_id' => $this->integration->id,
                'platform' => 'trendyol',
                'platform_order_number' => $orderNumber,
            ],
            [
                'platform_shipment_id' => $data['id'] ?? null, // Packet ID
                'platform_status' => $data['status'],
                'total_price' => $data['totalPrice'],
                'currency' => $data['currencyCode'] ?? 'TRY',
                'customer_first_name' => $data['customerFirstName'] ?? '',
                'customer_last_name' => $data['customerLastName'] ?? '',
                'order_date' => isset($data['orderDate']) ? Carbon::createFromTimestampMs($data['orderDate']) : now(),
                'raw_data' => $data,
            ]
        );

        // Note: Order Items logic would go here, iterating $data['lines']
        // I should implement items saving too.
        $order = Order::where('integration_id', $this->integration->id)
            ->where('platform_order_number', $orderNumber)
            ->first();

        if (isset($data['lines'])) {
            // Replace all items to keep state in sync
            OrderItem::where('order_id', $order->id)->delete();

            foreach ($data['lines'] as $line) {
                OrderItem::create(
                    [
                        'order_id' => $order->id,
                        'platform_line_item_id' => $line['id'] ?? null,
                        'product_name' => $line['productName'] ?? 'Unknown Product',
                        'quantity' => $line['quantity'] ?? 1,
                        'unit_price' => $line['price'] ?? 0,
                        'sku' => $line['sku'] ?? null,
                        'currency' => $line['currencyCode'] ?? ($data['currencyCode'] ?? 'TRY'),
                    ]
                );
            }
        }
    }
}
