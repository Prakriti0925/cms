<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductAsset;
use App\Models\ProductVersion;
use App\Models\User;
use App\Services\PackageSigner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PhaseFourLicensingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_and_license_seat_cap_and_release_entitlement_rules(): void
    {
        $customer = User::factory()->create();
        $product = Product::query()->create([
            'name' => 'Apex Agency Theme',
            'slug' => 'apex-agency-theme',
            'type' => 'theme',
            'summary' => 'Agency theme',
            'price_cents' => 7900,
            'currency' => 'USD',
            'status' => 'published',
        ]);
        $version = ProductVersion::query()->create([
            'product_id' => $product->id,
            'version' => '1.2.0',
            'changelog' => 'Added hero block',
            'is_active' => true,
            'released_at' => now(),
        ]);

        // Sign a temporary archive with Ed25519.
        $keypair = sodium_crypto_sign_keypair();
        $secretKeyB64 = base64_encode(sodium_crypto_sign_secretkey($keypair));
        $tmpZip = storage_path('framework/testing/apex-1.2.0.zip');
        File::ensureDirectoryExists(dirname($tmpZip));
        File::put($tmpZip, 'fake-zip-archive-bytes');

        $signed = app(PackageSigner::class)->signArchive(
            $tmpZip,
            'apex-agency-theme',
            '1.2.0',
            '1.0.0',
            'mkt-2026-01',
            $secretKeyB64,
        );
        File::delete($tmpZip);

        ProductAsset::query()->create([
            'product_version_id' => $version->id,
            'disk' => 'local',
            'path' => 'packages/apex-1.2.0.zip',
            'filename' => 'apex-1.2.0.zip',
            'size_bytes' => 22,
            'sha256_checksum' => $signed['sha256'],
            'signing_kid' => $signed['kid'],
            'ed25519_sig' => $signed['signature'],
            'min_cms_version' => '1.0.0',
        ]);

        $order = Order::query()->create([
            'order_number' => 'ORD-LIC-1',
            'user_id' => $customer->id,
            'status' => Order::STATUS_PAID,
            'subtotal_cents' => 7900,
            'total_cents' => 7900,
            'currency' => 'USD',
        ]);

        $license = License::query()->create([
            'license_id' => 'lic_98a1',
            'license_key' => 'KEY-APEX-1234',
            'order_id' => $order->id,
            'product_id' => $product->id,
            'ownership_status' => License::OWNERSHIP_OWNED,
            'update_entitlement_status' => 'active',
            'update_expires_at' => now()->addYear(),
            'seat_limit' => 1,
            'grace_days' => 21,
        ]);

        // Public catalog & detail endpoints.
        $this->getJson('/api/v1/catalog')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'apex-agency-theme'])
            ->assertJsonPath('data.0.price_cents', 7900)
            ->assertJsonPath('data.0.currency', 'USD')
            ->assertJsonStructure(['data' => [['category', 'product_url', 'price_cents', 'currency', 'latest_version']]]);
        $this->getJson('/api/v1/products/apex-agency-theme')->assertOk()->assertJsonFragment(['version' => '1.2.0']);

        // Activate seat 1 succeeds; seat 2 exceeds seat_limit (1).
        $this->postJson('/api/v1/licenses/activate', [
            'license_key' => 'KEY-APEX-1234',
            'domain' => 'example.com',
            'instance_uuid' => 'inst_1',
        ])->assertOk()->assertJsonPath('entitlement.ownership_status', 'owned');

        $this->postJson('/api/v1/licenses/activate', [
            'license_key' => 'KEY-APEX-1234',
            'domain' => 'second.com',
            'instance_uuid' => 'inst_2',
        ])->assertStatus(422);

        // Deactivate seat 1, then seat 2 succeeds.
        $this->postJson('/api/v1/licenses/deactivate', [
            'license_key' => 'KEY-APEX-1234',
            'domain' => 'example.com',
            'instance_uuid' => 'inst_1',
        ])->assertOk()->assertJson(['status' => 'deactivated']);

        $this->postJson('/api/v1/licenses/activate', [
            'license_key' => 'KEY-APEX-1234',
            'domain' => 'second.com',
            'instance_uuid' => 'inst_2',
        ])->assertOk();

        // Latest release succeeds with Ed25519 signature metadata.
        $this->withHeader('X-License-Key', 'KEY-APEX-1234')
            ->getJson('/api/v1/releases/apex-agency-theme/latest')
            ->assertOk()
            ->assertJson([
                'slug' => 'apex-agency-theme',
                'version' => '1.2.0',
                'sha256' => $signed['sha256'],
                'ed25519_sig' => $signed['signature'],
                'kid' => 'mkt-2026-01',
            ]);

        // Expired update_entitlement blocks new release downloads.
        $license->update(['update_expires_at' => now()->subDay()]);
        $this->withHeader('X-License-Key', 'KEY-APEX-1234')
            ->getJson('/api/v1/releases/apex-agency-theme/latest')
            ->assertForbidden();

        // Refunded license blocks new release downloads.
        $license->update([
            'update_expires_at' => now()->addYear(),
            'ownership_status' => License::OWNERSHIP_REFUNDED,
        ]);
        $this->withHeader('X-License-Key', 'KEY-APEX-1234')
            ->getJson('/api/v1/releases/apex-agency-theme/latest')
            ->assertForbidden();
    }
}
