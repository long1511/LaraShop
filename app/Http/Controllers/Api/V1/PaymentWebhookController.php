<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Payments\InvalidWebhookException;
use App\Payments\PaymentGatewayManager;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $provider, PaymentGatewayManager $gateways, PaymentService $payments): JsonResponse
    {
        try {
            $event = $gateways->gateway($provider)->parseWebhook($request);
        } catch (InvalidWebhookException $e) {
            Log::warning('Rejected payment webhook', ['provider' => $provider, 'reason' => $e->getMessage()]);

            return response()->json(['message' => 'Invalid webhook.'], 401);
        }

        // Always 200 once verified, so the provider stops retrying; the outcome is kept in payment_events
        return response()->json(['result' => $payments->handleWebhook($provider, $event)]);
    }
}
