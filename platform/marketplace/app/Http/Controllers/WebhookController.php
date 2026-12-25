<?php

namespace App\Http\Controllers;

use App\Services\WebhookProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function __construct(
        private readonly WebhookProcessor $processor,
    ) {}

    public function handle(Request $request, string $provider): JsonResponse
    {
        $secret = (string) config('marketplace.webhook_secret', '');
        $signature = (string) $request->header('X-Webhook-Signature', '');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        if ($secret === '' || ! hash_equals($expected, $signature)) {
            return response()->json(['error' => 'Invalid webhook signature.'], 401);
        }

        $validated = $request->validate([
            'event_id' => ['required', 'string', 'max:128'],
            'event_type' => ['required', 'string', 'in:payment.succeeded,payment.failed,refund.succeeded'],
            'order_number' => ['required', 'string', 'max:64'],
            'provider_payment_id' => ['nullable', 'string', 'max:128'],
            'provider_refund_id' => ['nullable', 'string', 'max:128'],
            'amount_cents' => ['nullable', 'integer', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'failure_reason' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->processor->handle(
            provider: $provider,
            eventId: $validated['event_id'],
            eventType: $validated['event_type'],
            payload: $validated,
        );

        return response()->json($result, 200);
    }
}
