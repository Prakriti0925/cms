<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Extensions\PackageVerifier;
use App\Licensing\Enums\LicenseState;
use App\Licensing\Models\LicenseCache;
use App\PageBuilder\BlockDefinition;
use App\PageBuilder\BlockRegistry;
use App\PageBuilder\PageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseOneCommercialEntitlementTest extends TestCase
{
    use RefreshDatabase;

    public function test_license_states_and_monotonic_clock_tamper_guard(): void
    {
        $active = LicenseCache::query()->create([
            'product_slug' => 'pro-blocks-pack',
            'license_key_fingerprint' => 'fp_1',
            'ownership_status' => 'owned',
            'update_entitlement_status' => 'active',
            'activation_status' => 'active',
            'verified_at' => now(),
            'grace_until' => now()->addDays(21),
        ]);
        $this->assertSame(LicenseState::Active, $active->resolveState());
        $this->assertTrue($active->isEntitled());

        // Clock rolled back 1 hour before verified_at -> tamper detected -> Expired
        $this->assertTrue($active->hasClockTampering(now()->subHour()));
        $this->assertSame(LicenseState::Expired, $active->resolveState(now()->subHour()));
        $this->assertFalse($active->isEntitled(now()->subHour()));

        // Grace state when activation is offline/inactive but within grace_until
        $active->update(['activation_status' => 'offline']);
        $this->assertSame(LicenseState::Grace, $active->resolveState());
        $this->assertTrue($active->isEntitled());

        // Revoked state immediately blocks entitlement even if grace_until is future
        $active->update(['ownership_status' => 'revoked']);
        $this->assertSame(LicenseState::Revoked, $active->resolveState());
        $this->assertFalse($active->isEntitled());
    }

    public function test_non_destructive_pro_block_fallback_in_public_and_editor_modes(): void
    {
        $proBlock = new class extends BlockDefinition
        {
            public function type(): string
            {
                return 'pro_pricing_test';
            }

            public function label(): string
            {
                return 'Pro Pricing';
            }

            public function view(): string
            {
                return 'theme::blocks.text';
            }

            public function requiresProduct(): ?string
            {
                return 'pro-blocks-pack';
            }
        };

        app(BlockRegistry::class)->register($proBlock);

        $doc = [
            'schema_version' => 1,
            'blocks' => [
                ['type' => 'pro_pricing_test', 'data' => ['body' => '<p>Pro Tier</p>']],
            ],
        ];

        $renderer = app(PageRenderer::class);

        // Without license: public mode renders safe semantic comment (no 500, no leak)
        $publicHtml = $renderer->render($doc, ['editor_mode' => false]);
        $this->assertSame('<!-- cms:block-unlicensed:pro_pricing_test -->', $publicHtml);

        // Editor mode renders fallback view
        $editorHtml = $renderer->render($doc, ['editor_mode' => true]);
        $this->assertStringNotContainsString('<!-- cms:block-unlicensed', $editorHtml);

        // With active license: renders normally
        LicenseCache::query()->create([
            'product_slug' => 'pro-blocks-pack',
            'license_key_fingerprint' => 'fp_2',
            'ownership_status' => 'owned',
            'update_entitlement_status' => 'active',
            'activation_status' => 'active',
            'verified_at' => now(),
            'grace_until' => now()->addDays(21),
        ]);

        $entitledHtml = $renderer->render($doc, ['editor_mode' => false]);
        $this->assertStringContainsString('Pro Tier', $entitledHtml);
    }

    public function test_dual_key_ed25519_verification_supports_key_rotation(): void
    {
        $kp1 = sodium_crypto_sign_keypair();
        $pub1 = base64_encode(sodium_crypto_sign_publickey($kp1));

        $kp2 = sodium_crypto_sign_keypair();
        $pub2 = base64_encode(sodium_crypto_sign_publickey($kp2));
        $sec2 = sodium_crypto_sign_secretkey($kp2);

        $tmpZip = tempnam(sys_get_temp_dir(), 'cms_pkg_');
        file_put_contents($tmpZip, 'deterministic-zip-bytes');
        $sha = hash_file('sha256', $tmpZip);

        // Sign with rotated secondary key (kid-2)
        $payload2 = "pro-blocks-pack|1.2.0|{$sha}|1.0.0|kid-2";
        $sig2 = base64_encode(sodium_crypto_sign_detached($payload2, $sec2));

        $verifier = new PackageVerifier([
            'kid-1' => $pub1,
            'kid-2' => $pub2,
        ]);

        // Passes using secondary rotated key even if primary sig is invalid
        $verifier->verify(
            zipPath: $tmpZip,
            expectedSha256: $sha,
            signatureBase64: base64_encode(str_repeat('0', SODIUM_CRYPTO_SIGN_BYTES)),
            kid: 'kid-1',
            slug: 'pro-blocks-pack',
            version: '1.2.0',
            minCmsVersion: '1.0.0',
            secondarySignatureBase64: $sig2,
            secondaryKid: 'kid-2',
        );

        @unlink($tmpZip);
        $this->assertTrue(true);
    }
}
