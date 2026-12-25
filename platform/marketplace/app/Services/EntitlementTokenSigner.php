<?php

namespace App\Services;

use App\Models\License;
use App\Models\LicenseActivation;

class EntitlementTokenSigner
{
    public const DEFAULT_KID = 'mkt-2026-01';

    /**
     * Build and sign a short-lived entitlement token payload.
     *
     * @return array{payload: array<string, mixed>, signature: string, kid: string}
     */
    public function sign(License $license, LicenseActivation $activation, ?string $secretKeyBase64 = null, string $kid = self::DEFAULT_KID): array
    {
        $issuedAt = now()->timestamp;
        $expiresAt = now()->addDays(7)->timestamp;

        $payload = [
            'kid' => $kid,
            'license_id' => $license->license_id,
            'product_slug' => $license->product->slug,
            'domain' => $activation->domain,
            'instance_uuid' => $activation->instance_uuid,
            'ownership_status' => $license->ownership_status,
            'update_entitlement' => [
                'status' => $license->hasActiveUpdateEntitlement() ? 'active' : 'expired',
                'expires_at' => $license->update_expires_at?->toIso8601String(),
            ],
            'activation_status' => $activation->status,
            'issued_at' => $issuedAt,
            'expires_at' => $expiresAt,
            'grace_days' => $license->grace_days,
        ];

        $canonical = json_encode($payload, JSON_THROW_ON_ERROR);
        $secretKeyB64 = $secretKeyBase64 ?? (string) config('marketplace.signing_private_key', '');

        if ($secretKeyB64 !== '' && ($rawSecret = base64_decode($secretKeyB64, true)) !== false && strlen($rawSecret) === SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            $signature = base64_encode(sodium_crypto_sign_detached($canonical, $rawSecret));
        } else {
            $signature = base64_encode(hash_hmac('sha256', $canonical, (string) (config('app.key') ?: 'dev-key'), true));
        }

        return [
            'payload' => $payload,
            'signature' => $signature,
            'kid' => $kid,
        ];
    }
}
