<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\License;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVersion;
use App\Models\User;
use App\Services\WebhookProcessor;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookLicenseIssuanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_paid_webhook_issues_licenses_idempotently_and_refund_revokes_them(): void
    {
        $user = User::factory()->create();
        $cat = ProductCategory::query()->create(['slug' => 'packs', 'name' => 'Packs']);
        $product = Product::query()->create([
            'product_category_id' => $cat->id,
            'slug' => 'pro-blocks-pack',
            'name' => 'Pro Blocks Pack',
            'type' => 'blocks',
            'summary' => 'Pro blocks',
            'description' => 'Pro blocks',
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

        $order = Order::query()->create([
            'order_number' => 'ORD-LIC-100',
            'user_id' => $user->id,
            'status' => Order::STATUS_PENDING,
            'subtotal_cents' => 4900,
            'total_cents' => 4900,
            'currency' => 'USD',
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_version_id' => $version->id,
            'unit_price_cents' => 4900,
            'quantity' => 1,
        ]);

        $processor = app(WebhookProcessor::class);

        // Failed payment does NOT issue licenses
        $processor->handle('stripe', 'evt_fail_1', 'payment.failed', [
            'order_number' => $order->order_number,
            'failure_reason' => 'Declined',
        ]);
        $this->assertSame(0, License::query()->where('order_id', $order->id)->count());

        // Paid webhook issues exactly 1 license
        $res1 = $processor->handle('stripe', 'evt_paid_1', 'payment.succeeded', [
            'order_number' => $order->order_number,
            'amount_cents' => 4900,
            'currency' => 'USD',
        ]);
        $this->assertFalse($res1['duplicate']);
        $this->assertSame(Order::STATUS_PAID, $res1['order_status']);
        $this->assertSame(1, License::query()->where('order_id', $order->id)->count());

        $license = License::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertSame(License::OWNERSHIP_OWNED, $license->ownership_status);
        $this->assertSame('active', $license->update_entitlement_status);

        // Replaying the same webhook event is idempotent (still 1 license)
        $res2 = $processor->handle('stripe', 'evt_paid_1', 'payment.succeeded', [
            'order_number' => $order->order_number,
        ]);
        $this->assertTrue($res2['duplicate']);
        $this->assertSame(1, License::query()->where('order_id', $order->id)->count());

        // Refund webhook marks order refunded and revokes issued license
        $processor->handle('stripe', 'evt_ref_1', 'refund.succeeded', [
            'order_number' => $order->order_number,
            'amount_cents' => 4900,
        ]);
        $license->refresh();
        $this->assertSame(License::OWNERSHIP_REFUNDED, $license->ownership_status);
        $this->assertSame('revoked', $license->update_entitlement_status);

        // Direct duplicate (order_id, product_id) insert is blocked by DB unique index
        $this->expectException(QueryException::class);
        License::query()->create([
            'license_id' => 'lic_dup_test',
            'license_key' => 'KEY-DUP-TEST-999',
            'order_id' => $order->id,
            'product_id' => $product->id,
            'ownership_status' => License::OWNERSHIP_OWNED,
            'update_entitlement_status' => 'active',
        ]);
    }
}
