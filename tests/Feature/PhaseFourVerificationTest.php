<?php

namespace Tests\Feature;

use App\Core\Enums\Role;
use App\Extensions\PackageVerifier;
use App\Licensing\LicenseManager;
use App\Licensing\Models\LicenseCache;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class PhaseFourVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_package_verifier_validates_ed25519_and_rejects_tampered_archives_or_wrong_kid(): void
    {
        $keypair = sodium_crypto_sign_keypair();
        $publicKeyB64 = base64_encode(sodium_crypto_sign_publickey($keypair));
        $secretKey = sodium_crypto_sign_secretkey($keypair);

        $tmpZip = storage_path('framework/testing/pkg-verify-'.uniqid().'.zip');
        File::ensureDirectoryExists(dirname($tmpZip));
        File::put($tmpZip, 'authentic-extension-zip-bytes');

        $sha256 = hash_file('sha256', $tmpZip);
        $canonical = "apex-agency-theme|1.2.0|{$sha256}|1.0.0|mkt-2026-01";
        $sigB64 = base64_encode(sodium_crypto_sign_detached($canonical, $secretKey));

        $verifier = new PackageVerifier(['mkt-2026-01' => $publicKeyB64]);

        // Valid archive passes.
        $verifier->verify($tmpZip, $sha256, $sigB64, 'mkt-2026-01', 'apex-agency-theme', '1.2.0', '1.0.0');
        $this->assertTrue(true);

        // Wrong kid rejected.
        try {
            $verifier->verify($tmpZip, $sha256, $sigB64, 'unknown-kid', 'apex-agency-theme', '1.2.0', '1.0.0');
            $this->fail('Expected RuntimeException for unknown kid.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Unknown signing key ID', $e->getMessage());
        }

        // Altered metadata (version) rejected.
        try {
            $verifier->verify($tmpZip, $sha256, $sigB64, 'mkt-2026-01', 'apex-agency-theme', '9.9.9', '1.0.0');
            $this->fail('Expected RuntimeException for altered metadata.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('signature verification failed', $e->getMessage());
        }

        // Tampered ZIP bytes rejected.
        File::put($tmpZip, 'tampered-bytes');
        try {
            $verifier->verify($tmpZip, $sha256, $sigB64, 'mkt-2026-01', 'apex-agency-theme', '1.2.0', '1.0.0');
            $this->fail('Expected RuntimeException for tampered ZIP.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('SHA-256 checksum mismatch', $e->getMessage());
        } finally {
            File::delete($tmpZip);
        }
    }

    public function test_outage_resilience_grace_period_and_refunded_entitlement_blocking(): void
    {
        $cache = LicenseCache::query()->create([
            'product_slug' => 'apex-agency-theme',
            'license_key_fingerprint' => hash('sha256', 'KEY-APEX-1234'),
            'ownership_status' => 'owned',
            'update_entitlement_status' => 'active',
            'update_expires_at' => now()->addYear(),
            'activation_status' => 'active',
            'verified_at' => now()->subDay(),
            'grace_until' => now()->addDays(20),
        ]);

        // First call simulates Marketplace 503 outage; second call returns verified refund.
        Http::fake([
            '*/api/v1/licenses/verify' => Http::sequence()
                ->push(['error' => 'Service Unavailable'], 503)
                ->push([
                    'entitlement' => [
                        'ownership_status' => 'refunded',
                        'update_entitlement' => ['status' => 'expired', 'expires_at' => now()->subDay()->toIso8601String()],
                        'activation_status' => 'active',
                    ],
                    'grace_until' => now()->addDays(21)->toIso8601String(),
                ], 200),
        ]);

        $manager = app(LicenseManager::class);
        $outageResult = $manager->verify($cache, 'KEY-APEX-1234', 'example.com', 'inst_1');

        $this->assertSame('offline_grace', $outageResult['status']);
        $this->assertTrue($outageResult['within_grace']);
        $this->get('/')->assertOk();

        $refundResult = $manager->verify($cache, 'KEY-APEX-1234', 'example.com', 'inst_1');
        $this->assertSame('verified', $refundResult['status']);
        $this->assertFalse($refundResult['license']->canDownloadUpdates());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'license.entitlement_blocked',
        ]);
    }

    public function test_in_admin_marketplace_licenses_and_extensions_pages_enforce_administrator_access(): void
    {
        Http::fake([
            '*/api/v1/catalog' => Http::response(['data' => []], 200),
        ]);

        $admin = User::factory()->create(['role' => Role::Administrator]);
        $author = User::factory()->create(['role' => Role::Author]);

        foreach (['/admin/marketplace-browser', '/admin/licenses-manager', '/admin/extensions-manager'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
            $this->actingAs($author)->get($url)->assertForbidden();
        }
    }
}
