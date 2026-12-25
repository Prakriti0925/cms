<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductAsset;
use App\Models\ProductCategory;
use App\Models\ProductVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalControllerDownloadTest extends TestCase
{
    use RefreshDatabase;

    private function createProductWithAsset(string $slug): array
    {
        $cat = ProductCategory::query()->firstOrCreate(['slug' => 'packs'], ['name' => 'Packs']);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'slug' => $slug,
            'name' => ucfirst($slug),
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
        $path = "packages/{$slug}.zip";
        Storage::disk('local')->put($path, 'zip-bytes');
        $asset = ProductAsset::query()->create([
            'product_version_id' => $version->id,
            'disk' => 'local',
            'path' => $path,
            'filename' => "{$slug}.zip",
            'size_bytes' => 9,
            'sha256_checksum' => hash('sha256', 'zip-bytes'),
            'signing_kid' => 'mkt-2026-01',
            'ed25519_sig' => 'sig',
        ]);

        return [$product, $version, $asset];
    }

    public function test_legitimate_owner_can_download_purchased_asset_but_cannot_idor_other_product_asset(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        [$ownedProduct, $ownedVersion, $ownedAsset] = $this->createProductWithAsset('owned-pack');
        [, , $unownedAsset] = $this->createProductWithAsset('unowned-pack');

        $order = Order::query()->create([
            'order_number' => 'ORD-DL-1',
            'user_id' => $owner->id,
            'status' => Order::STATUS_PAID,
            'subtotal_cents' => 4900,
            'total_cents' => 4900,
            'currency' => 'USD',
            'paid_at' => now(),
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $ownedProduct->id,
            'product_version_id' => $ownedVersion->id,
            'unit_price_cents' => 4900,
            'quantity' => 1,
        ]);

        // Unauthenticated JSON rejected with 401
        $this->getJson(route('portal.download', ['order' => $order->id, 'asset' => $ownedAsset->id]))
            ->assertStatus(401);

        // Unauthenticated HTML browser request redirects cleanly to /admin/login
        $this->get(route('portal.download', ['order' => $order->id, 'asset' => $ownedAsset->id]))
            ->assertRedirect('/admin/login');

        // Legitimate owner succeeds
        $this->actingAs($owner)
            ->get(route('portal.download', ['order' => $order->id, 'asset' => $ownedAsset->id]))
            ->assertOk();

        // Owner trying to IDOR an asset NOT in their order -> 403
        $this->actingAs($owner)
            ->get(route('portal.download', ['order' => $order->id, 'asset' => $unownedAsset->id]))
            ->assertStatus(403);

        // Different user trying to download owner's order -> 403
        $this->actingAs($otherUser)
            ->get(route('portal.download', ['order' => $order->id, 'asset' => $ownedAsset->id]))
            ->assertStatus(403);

        // Unpaid / refunded order -> 403
        $order->update(['status' => Order::STATUS_REFUNDED]);
        $this->actingAs($owner)
            ->get(route('portal.download', ['order' => $order->id, 'asset' => $ownedAsset->id]))
            ->assertStatus(403);
    }
}
