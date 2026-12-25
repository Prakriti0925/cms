<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DownloadAuditLog;
use App\Models\License;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductAsset;
use App\Models\ProductCategory;
use App\Models\ProductVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SignedReleaseDownloadTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{order: Order, license: License, asset: ProductAsset}
     */
    private function makeEntitledOrder(string $ownership = License::OWNERSHIP_OWNED): array
    {
        Storage::fake('local');

        $customer = User::factory()->create();
        $category = ProductCategory::query()->firstOrCreate(['slug' => 'packs'], ['name' => 'Packs']);
        $product = Product::query()->create([
            'product_category_id' => $category->id,
            'slug' => 'signed-pack',
            'name' => 'Signed Pack',
            'type' => 'blocks',
            'summary' => 'Summary',
            'description' => 'Description',
            'price_cents' => 4900,
            'currency' => 'USD',
            'status' => 'published',
        ]);
        $version = ProductVersion::query()->create([
            'product_id' => $product->id,
            'version' => '1.0.0',
            'is_active' => true,
            'released_at' => now(),
        ]);
        $path = 'packages/signed-pack.zip';
        Storage::disk('local')->put($path, 'zip-bytes');
        $asset = ProductAsset::query()->create([
            'product_version_id' => $version->id,
            'disk' => 'local',
            'path' => $path,
            'filename' => 'signed-pack.zip',
            'size_bytes' => 9,
            'sha256_checksum' => hash('sha256', 'zip-bytes'),
            'signing_kid' => 'mkt-2026-01',
            'ed25519_sig' => 'sig',
        ]);

        $order = Order::query()->create([
            'order_number' => 'ORD-SIGNED-1',
            'user_id' => $customer->id,
            'status' => Order::STATUS_PAID,
            'subtotal_cents' => 4900,
            'total_cents' => 4900,
            'currency' => 'USD',
            'paid_at' => now(),
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_version_id' => $version->id,
            'unit_price_cents' => 4900,
            'quantity' => 1,
        ]);
        $license = License::query()->create([
            'license_id' => 'lic_signed_1',
            'license_key' => 'KEY-SIGNED-1',
            'order_id' => $order->id,
            'product_id' => $product->id,
            'ownership_status' => $ownership,
            'update_entitlement_status' => 'active',
            'update_expires_at' => now()->addYear(),
            'seat_limit' => 1,
            'grace_days' => 21,
        ]);

        return ['order' => $order, 'license' => $license, 'asset' => $asset];
    }

    public function test_valid_signed_download_returns_asset_and_writes_allowed_audit_log(): void
    {
        ['order' => $order, 'license' => $license, 'asset' => $asset] = $this->makeEntitledOrder();

        $url = URL::temporarySignedRoute('api.releases.download', now()->addMinutes(5), [
            'order' => $order->id,
            'asset' => $asset->id,
        ]);

        $this->get($url)->assertOk();
        $this->assertDatabaseHas('download_audit_logs', [
            'order_id' => $order->id,
            'product_asset_id' => $asset->id,
            'status' => 'allowed',
        ]);

        $this->withHeader('X-License-Key', $license->license_key)
            ->getJson('/api/v1/releases/signed-pack/latest')
            ->assertOk()
            ->assertJsonPath('download_url', fn (string $value): bool => str_contains($value, '/api/v1/releases/download/'));
    }

    public function test_expired_or_tampered_signature_is_rejected(): void
    {
        ['order' => $order, 'asset' => $asset] = $this->makeEntitledOrder();

        $expired = URL::temporarySignedRoute('api.releases.download', now()->subMinute(), [
            'order' => $order->id,
            'asset' => $asset->id,
        ]);
        $this->get($expired)->assertForbidden();

        $valid = URL::temporarySignedRoute('api.releases.download', now()->addMinutes(5), [
            'order' => $order->id,
            'asset' => $asset->id,
        ]);
        $tampered = preg_replace('/signature=[^&]+/', 'signature=invalid', $valid);
        $this->get((string) $tampered)->assertForbidden();
    }

    public function test_revoked_license_blocks_signed_download_and_writes_denied_audit_log(): void
    {
        ['order' => $order, 'asset' => $asset] = $this->makeEntitledOrder(License::OWNERSHIP_REVOKED);

        $url = URL::temporarySignedRoute('api.releases.download', now()->addMinutes(5), [
            'order' => $order->id,
            'asset' => $asset->id,
        ]);

        $this->get($url)->assertForbidden();
        $this->assertDatabaseHas('download_audit_logs', [
            'order_id' => $order->id,
            'product_asset_id' => $asset->id,
            'status' => 'denied',
            'reason' => 'license_revoked',
        ]);
        $this->assertSame(1, DownloadAuditLog::query()->where('status', 'denied')->count());
    }
}
