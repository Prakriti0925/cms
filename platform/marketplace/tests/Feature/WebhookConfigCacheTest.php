<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookConfigCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_rejects_when_configured_secret_is_empty(): void
    {
        config(['marketplace.webhook_secret' => '']);

        $payload = json_encode([
            'event_id' => 'evt_empty_1',
            'event_type' => 'payment.succeeded',
            'order_number' => 'ORD-MISSING',
        ]);

        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => hash_hmac('sha256', (string) $payload, ''),
        ], $payload)->assertStatus(401);
    }

    public function test_webhook_rejects_invalid_signature_against_configured_secret(): void
    {
        config(['marketplace.webhook_secret' => 'whsec_test_config_only']);

        $payload = json_encode([
            'event_id' => 'evt_bad_sig_1',
            'event_type' => 'payment.succeeded',
            'order_number' => 'ORD-MISSING',
        ]);

        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => 'invalid-signature',
        ], $payload)->assertStatus(401);
    }
}
