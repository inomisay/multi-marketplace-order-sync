<?php

namespace App\Http\Controllers;

use App\Models\Integration;
use App\Models\Webhook;
use App\Services\WebhookService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Handles webhooks from marketplaces - they hit our URL when order status changes.
 * Way better than constantly checking for updates ourselves.
 */
class WebhookController extends Controller
{
    protected $webhookService;

    public function __construct(WebhookService $webhookService)
    {
        $this->webhookService = $webhookService;
    }

    /**
     * List all webhooks for integration
     */
    public function index(Request $request, $integrationId)
    {
        $integration = Integration::findOrFail($integrationId);
        $webhooks = $integration->webhooks()->get();

        return response()->json($webhooks);
    }

    /**
     * Create new webhook
     */
    public function store(Request $request, $integrationId)
    {
        $integration = Integration::findOrFail($integrationId);

        $validator = Validator::make($request->all(), [
            'url' => 'required|url',
            'authentication_type' => 'required|in:BASIC_AUTHENTICATION,API_KEY',
            'username' => 'required_if:authentication_type,BASIC_AUTHENTICATION',
            'password' => 'required_if:authentication_type,BASIC_AUTHENTICATION',
            'api_key' => 'required_if:authentication_type,API_KEY',
            'subscribed_statuses' => 'required|array|min:1',
            'subscribed_statuses.*' => 'in:CREATED,PICKING,INVOICED,SHIPPED,CANCELLED,DELIVERED,UNDELIVERED,RETURNED,UNSUPPLIED,AWAITING,UNPACKED,AT_COLLECTION_POINT,VERIFIED',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        try {
            $webhook = $this->webhookService->createWebhook($integration, $request->all());
            return response()->json($webhook, 201);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Update webhook
     */
    public function update(Request $request, $integrationId, $webhookId)
    {
        $integration = Integration::findOrFail($integrationId);
        $webhook = $integration->webhooks()->findOrFail($webhookId);

        $validator = Validator::make($request->all(), [
            'url' => 'sometimes|url',
            'subscribed_statuses' => 'sometimes|array|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        try {
            $webhook = $this->webhookService->updateWebhook($webhook, $request->all());
            return response()->json($webhook);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Delete webhook
     */
    public function destroy($integrationId, $webhookId)
    {
        $integration = Integration::findOrFail($integrationId);
        $webhook = $integration->webhooks()->findOrFail($webhookId);
        $webhook->delete();

        return response()->json(['message' => 'Webhook deleted successfully']);
    }

    /**
     * Activate webhook
     */
    public function activate($integrationId, $webhookId)
    {
        $integration = Integration::findOrFail($integrationId);
        $webhook = $integration->webhooks()->findOrFail($webhookId);
        $webhook->update(['status' => 'ACTIVE', 'retry_count' => 0]);

        return response()->json($webhook);
    }

    /**
     * Deactivate webhook
     */
    public function deactivate($integrationId, $webhookId)
    {
        $integration = Integration::findOrFail($integrationId);
        $webhook = $integration->webhooks()->findOrFail($webhookId);
        $webhook->update(['status' => 'PASSIVE']);

        return response()->json($webhook);
    }
}
