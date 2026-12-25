<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Licensing\LicenseManager;
use Tests\TestCase;

class ProductionRecoveryAndKeyRotationTest extends TestCase
{
    public function test_license_manager_uses_cached_config_marketplace_url(): void
    {
        config()->set('cms.marketplace_url', 'https://marketplace.example.test/');

        $manager = app(LicenseManager::class);

        $this->assertSame('https://marketplace.example.test', $manager->baseUrl());
    }

    public function test_ed25519_dual_key_rotation_verifies_known_kids_and_rejects_unknown_or_revoked(): void
    {
        if (! extension_loaded('sodium')) {
            $this->markTestSkipped('ext-sodium is required for Ed25519 verification.');
        }

        $oldKeyPair = sodium_crypto_sign_keypair();
        $oldSecret = sodium_crypto_sign_secretkey($oldKeyPair);
        $oldPublic = sodium_crypto_sign_publickey($oldKeyPair);

        $newKeyPair = sodium_crypto_sign_keypair();
        $newSecret = sodium_crypto_sign_secretkey($newKeyPair);
        $newPublic = sodium_crypto_sign_publickey($newKeyPair);

        $trustedPublicKeys = [
            'mkt-2026-01' => $oldPublic,
            'mkt-2026-02' => $newPublic,
        ];

        $verify = static function (string $payload, string $signatureB64, string $kid) use ($trustedPublicKeys): bool {
            if (! isset($trustedPublicKeys[$kid])) {
                return false;
            }

            $signature = base64_decode($signatureB64, true);
            if ($signature === false || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
                return false;
            }

            return sodium_crypto_sign_verify_detached($signature, $payload, $trustedPublicKeys[$kid]);
        };

        $payloadOld = json_encode(['kid' => 'mkt-2026-01', 'product_slug' => 'pro-blocks-pack'], JSON_THROW_ON_ERROR);
        $sigOld = base64_encode(sodium_crypto_sign_detached($payloadOld, $oldSecret));

        $payloadNew = json_encode(['kid' => 'mkt-2026-02', 'product_slug' => 'apex-agency-theme'], JSON_THROW_ON_ERROR);
        $sigNew = base64_encode(sodium_crypto_sign_detached($payloadNew, $newSecret));

        // Both active and newly rotated keys verify during dual-key window.
        $this->assertTrue($verify($payloadOld, $sigOld, 'mkt-2026-01'));
        $this->assertTrue($verify($payloadNew, $sigNew, 'mkt-2026-02'));

        // Unknown / revoked kid is rejected.
        $this->assertFalse($verify($payloadOld, $sigOld, 'mkt-revoked-00'));

        // Cross-key mismatch is rejected.
        $this->assertFalse($verify($payloadOld, $sigOld, 'mkt-2026-02'));
    }
}
