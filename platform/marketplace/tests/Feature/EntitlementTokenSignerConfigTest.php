<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Product;
use App\Services\EntitlementTokenSigner;
use Tests\TestCase;

class EntitlementTokenSignerConfigTest extends TestCase
{
    public function test_signs_with_ed25519_from_marketplace_config_and_verifies_with_public_key(): void
    {
        $keypair = sodium_crypto_sign_keypair();
        $secretKey = sodium_crypto_sign_secretkey($keypair);
        $publicKey = sodium_crypto_sign_publickey($keypair);

        config(['marketplace.signing_private_key' => base64_encode($secretKey)]);

        $product = new Product(['slug' => 'pro-blocks-pack']);
        $license = new License([
            'license_id' => 'lic_cfg_test',
            'ownership_status' => License::OWNERSHIP_OWNED,
            'update_entitlement_status' => 'active',
            'update_expires_at' => now()->addYear(),
            'grace_days' => 21,
        ]);
        $license->setRelation('product', $product);

        $activation = new LicenseActivation([
            'domain' => 'example.test',
            'instance_uuid' => 'inst-1',
            'status' => 'active',
        ]);

        $token = app(EntitlementTokenSigner::class)->sign($license, $activation);
        $canonical = json_encode($token['payload'], JSON_THROW_ON_ERROR);
        $rawSig = base64_decode($token['signature'], true);

        $this->assertNotFalse($rawSig);
        $this->assertTrue(sodium_crypto_sign_verify_detached($rawSig, $canonical, $publicKey));
    }

    public function test_falls_back_to_config_app_key_when_ed25519_key_is_empty(): void
    {
        config([
            'marketplace.signing_private_key' => '',
            'app.key' => 'base64:test-config-key-only',
        ]);

        $product = new Product(['slug' => 'pro-blocks-pack']);
        $license = new License([
            'license_id' => 'lic_hmac_test',
            'ownership_status' => License::OWNERSHIP_OWNED,
            'update_entitlement_status' => 'active',
            'update_expires_at' => now()->addYear(),
            'grace_days' => 21,
        ]);
        $license->setRelation('product', $product);

        $activation = new LicenseActivation([
            'domain' => 'example.test',
            'instance_uuid' => 'inst-2',
            'status' => 'active',
        ]);

        $token = app(EntitlementTokenSigner::class)->sign($license, $activation);
        $canonical = json_encode($token['payload'], JSON_THROW_ON_ERROR);
        $expected = base64_encode(hash_hmac('sha256', $canonical, 'base64:test-config-key-only', true));

        $this->assertSame($expected, $token['signature']);
    }
}
