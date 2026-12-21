<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\WebhookEvent;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class WebhookProcessor
{
    /**
     * Process a payment or refund webhook idempotently inside a database transaction.
     *
     * @param  array<string, mixed>  $payload
     * @return array{duplicate: bool, event_id: string, order_status: ?string}
     */
    public function handle(string $provider, string $eventId, string $eventType, array $payload): array
    {
        return DB::transaction(function () use ($provider, $eventId, $eventType, $payload): array {
            if (WebhookEvent::query()->where('provider_event_id', $eventId)->exists()) {
                return [
                    'duplicate' => true,
                    'event_id' => $eventId,
                    'order_status' => null,
                ];
            }

            try {
                WebhookEvent::query()->create([
                    'provider' => $provider,
                    'provider_event_id' => $eventId,
                    'event_type' => $eventType,
                    'status' => 'processed',
                    'payload' => $payload,
                    'processed_at' => now(),
                ]);
            } catch (QueryException) {
                return [
                    'duplicate' => true,
                    'event_id' => $eventId,
                    'order_status' => null,
                ];
            }

            $order = Order::query()
                ->lockForUpdate()
                ->where('order_number', (string) ($payload['order_number'] ?? ''))
                ->firstOrFail();

            if ($eventType === 'payment.succeeded') {
                Payment::query()->create([
                    'order_id' => $order->getKey(),
                    'provider' => $provider,
                    'provider_payment_id' => (string) ($payload['provider_payment_id'] ?? $eventId),
                    'provider_event_id' => $eventId,
                    'amount_cents' => (int) ($payload['amount_cents'] ?? $order->total_cents),
                    'currency' => (string) ($payload['currency'] ?? $order->currency),
                    'status' => 'succeeded',
                    'payload' => $payload,
                    'processed_at' => now(),
                ]);

                $order->update([
                    'status' => Order::STATUS_PAID,
                    'paid_at' => now(),
                    'renews_at' => now()->addYear(),
                    'failure_reason' => null,
                ]);
            } elseif ($eventType === 'payment.failed') {
                Payment::query()->create([
                    'order_id' => $order->getKey(),
                    'provider' => $provider,
                    'provider_payment_id' => (string) ($payload['provider_payment_id'] ?? $eventId),
                    'provider_event_id' => $eventId,
                    'amount_cents' => (int) ($payload['amount_cents'] ?? $order->total_cents),
                    'currency' => (string) ($payload['currency'] ?? $order->currency),
                    'status' => 'failed',
                    'payload' => $payload,
                    'processed_at' => now(),
                ]);

                $order->update([
                    'status' => Order::STATUS_PAYMENT_FAILED,
                    'failure_reason' => (string) ($payload['failure_reason'] ?? 'Payment declined'),
                ]);
            } elseif ($eventType === 'refund.succeeded') {
                $payment = $order->payments()->where('status', 'succeeded')->latest()->first();

                Refund::query()->create([
                    'order_id' => $order->getKey(),
                    'payment_id' => $payment?->getKey(),
                    'provider_refund_id' => (string) ($payload['provider_refund_id'] ?? $eventId),
                    'provider_event_id' => $eventId,
                    'amount_cents' => (int) ($payload['amount_cents'] ?? $order->total_cents),
                    'reason' => (string) ($payload['reason'] ?? 'Customer refund'),
                    'status' => 'succeeded',
                    'processed_at' => now(),
                ]);

                $order->update([
                    'status' => Order::STATUS_REFUNDED,
                    'refunded_at' => now(),
                ]);
            }

            return [
                'duplicate' => false,
                'event_id' => $eventId,
                'order_status' => $order->fresh()->status,
            ];
        });
    }
}
