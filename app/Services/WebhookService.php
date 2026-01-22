<?php

namespace App\Services;

use App\Models\Integration;
use App\Models\Webhook;
use App\Models\WebhookLog;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebhookService
{
    /**
     * Create webhook for integration
     */
    public function createWebhook(Integration $integration, array $data): Webhook
    {
        // Validate max webhook count (15 per seller)
        if ($integration->webhooks()->count() >= 15) {
            throw new \Exception('Maximum 15 webhooks allowed per integration');
        }

        // Validate URL restrictions
        $this->validateWebhookUrl($data['url']);

        return $integration->webhooks()->create($data);
    }

    /**
     * Update webhook
     */
    public function updateWebhook(Webhook $webhook, array $data): Webhook
    {
        if (isset($data['url'])) {
            $this->validateWebhookUrl($data['url']);
        }

        $webhook->update($data);
        return $webhook->fresh();
    }

    /**
     * Notify webhook about order status change
     */
    public function notifyWebhooks(Order $order, string $oldStatus = null): void
    {
        $integration = $order->integration;
        $newStatus = strtoupper($order->platform_status);

        // Get all active webhooks subscribed to this status
        $webhooks = $integration->webhooks()
            ->where('status', 'ACTIVE')
            ->get()
            ->filter(fn($webhook) => $webhook->shouldNotify($newStatus));

        foreach ($webhooks as $webhook) {
            $this->sendWebhook($webhook, $order, $newStatus);
        }
    }

    /**
     * Send webhook notification
     */
    protected function sendWebhook(Webhook $webhook, Order $order, string $eventType): void
    {
        $payload = [
            'eventType' => $eventType,
            'orderNumber' => $order->platform_order_number,
            'sellerId' => $order->integration->credentials['sellerId'] ?? null,
            'status' => $order->platform_status,
            'orderDate' => $order->order_date->timestamp * 1000,
            'lastModifiedDate' => $order->updated_at->timestamp * 1000,
        ];

        try {
            $http = Http::timeout(10);

            // Add authentication
            if ($webhook->authentication_type === 'BASIC_AUTHENTICATION') {
                $http = $http->withBasicAuth($webhook->username, $webhook->password);
            } elseif ($webhook->authentication_type === 'API_KEY') {
                $http = $http->withHeaders(['x-api-key' => $webhook->api_key]);
            }

            $response = $http->post($webhook->url, $payload);

            // Log success
            $this->logWebhook($webhook, $order, $eventType, $payload, $response->status(), $response->body(), $response->successful());

            // Reset retry count on success
            if ($response->successful()) {
                $webhook->update(['retry_count' => 0]);
            }
        } catch (\Exception $e) {
            Log::error("Webhook failed: {$webhook->id}", ['error' => $e->getMessage()]);
            
            // Log failure
            $this->logWebhook($webhook, $order, $eventType, $payload, null, $e->getMessage(), false);

            // Increment retry count
            $webhook->increment('retry_count');
            $webhook->update(['last_retry_at' => now()]);

            // Deactivate after 3 failed attempts
            if ($webhook->retry_count >= 3) {
                $webhook->update(['status' => 'PASSIVE']);
            }
        }
    }

    /**
     * Log webhook call
     */
    protected function logWebhook(Webhook $webhook, Order $order, string $eventType, array $request, ?int $statusCode, ?string $response, bool $success): void
    {
        WebhookLog::create([
            'webhook_id' => $webhook->id,
            'order_id' => $order->id,
            'event_type' => $eventType,
            'request_body' => json_encode($request),
            'response_code' => $statusCode,
            'response_body' => $response,
            'success' => $success,
        ]);
    }

    /**
     * Validate webhook URL
     */
    protected function validateWebhookUrl(string $url): void
    {
        $lowerUrl = strtolower($url);
        
        $forbidden = ['trendyol', 'dolap', 'localhost'];
        foreach ($forbidden as $keyword) {
            if (str_contains($lowerUrl, $keyword)) {
                throw new \Exception("Webhook URL cannot contain '{$keyword}'");
            }
        }
    }
}
