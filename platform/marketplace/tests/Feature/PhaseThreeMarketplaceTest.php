<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductAsset;
use App\Models\ProductCategory;
use App\Models\ProductVersion;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseThreeMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private function sign(string $body): string
    {
        return hash_hmac('sha256', $body, (string) env('MARKETPLACE_WEBHOOK_SECRET', 'local-dev-webhook-secret'));
    }

    public function test_duplicate_payment_webhooks_are_idempotent(): void
    {
        $customer = User::factory()->create();
        $order = Order::query()->create([
            'order_number' => 'ORD-1001',
            'user_id' => $customer->id,
            'status' => Order::STATUS_PENDING,
            'subtotal_cents' => 4900,
            'total_cents' => 4900,
            'currency' => 'USD',
        ]);

        $payload = json_encode([
            'event_id' => 'evt_pay_1001',
            'event_type' => 'payment.succeeded',
            'order_number' => 'ORD-1001',
            'provider_payment_id' => 'pay_1001',
            'amount_cents' => 4900,
            'currency' => 'USD',
        ], JSON_THROW_ON_ERROR);

        $headers = ['X-Webhook-Signature' => $this->sign($payload)];

        // First delivery processes the payment.
        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $headers['X-Webhook-Signature'],
        ], $payload)
            ->assertOk()
            ->assertJson(['duplicate' => false, 'order_status' => Order::STATUS_PAID]);

        // Duplicate delivery is idempotent and does not create a second Payment.
        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $headers['X-Webhook-Signature'],
        ], $payload)
            ->assertOk()
            ->assertJson(['duplicate' => true]);

        $this->assertSame(1, Payment::query()->count());
        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
    }

    public function test_refund_updates_target_order_without_mutating_unrelated_orders(): void
    {
        $customer = User::factory()->create();

        $orderA = Order::query()->create([
            'order_number' => 'ORD-A',
            'user_id' => $customer->id,
            'status' => Order::STATUS_PAID,
            'subtotal_cents' => 2900,
            'total_cents' => 2900,
            'currency' => 'USD',
            'paid_at' => now()->subDay(),
        ]);

        $orderB = Order::query()->create([
            'order_number' => 'ORD-B',
            'user_id' => $customer->id,
            'status' => Order::STATUS_PAID,
            'subtotal_cents' => 5900,
            'total_cents' => 5900,
            'currency' => 'USD',
            'paid_at' => now()->subDay(),
        ]);

        $payload = json_encode([
            'event_id' => 'evt_ref_a',
            'event_type' => 'refund.succeeded',
            'order_number' => 'ORD-A',
            'provider_refund_id' => 'ref_a',
            'amount_cents' => 2900,
            'reason' => 'Requested by customer',
        ], JSON_THROW_ON_ERROR);

        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $this->sign($payload),
        ], $payload)
            ->assertOk()
            ->assertJson(['duplicate' => false, 'order_status' => Order::STATUS_REFUNDED]);

        $this->assertSame(Order::STATUS_REFUNDED, $orderA->fresh()->status);
        $this->assertSame(Order::STATUS_PAID, $orderB->fresh()->status);
        $this->assertSame(1, Refund::query()->count());
    }

    public function test_customer_portal_reflects_failed_payment_recovery_and_logs_downloads(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('packages/pro-seo-1.0.0.zip', 'zip-binary-content');

        $customer = User::factory()->create();
        $category = ProductCategory::query()->create(['name' => 'SEO', 'slug' => 'seo']);
        $product = Product::query()->create([
            'product_category_id' => $category->id,
            'name' => 'Pro SEO Pack',
            'slug' => 'pro-seo-pack',
            'type' => 'module',
            'summary' => 'Advanced SEO tools',
            'description' => 'Full SEO suite',
            'price_cents' => 4900,
            'currency' => 'USD',
            'status' => 'published',
        ]);
        $version = ProductVersion::query()->create([
            'product_id' => $product->id,
            'version' => '1.0.0',
            'changelog' => 'Initial release',
            'released_at' => now(),
        ]);
        $asset = ProductAsset::query()->create([
            'product_version_id' => $version->id,
            'disk' => 'local',
            'path' => 'packages/pro-seo-1.0.0.zip',
            'filename' => 'pro-seo-1.0.0.zip',
            'size_bytes' => 18,
            'sha256_checksum' => hash('sha256', 'zip-binary-content'),
        ]);

        // Public catalog & detail pages render published product.
        $this->get('/')->assertOk()->assertSee('Pro SEO Pack');
        $this->get('/products/pro-seo-pack')->assertOk()->assertSee('Initial release');

        $failedOrder = Order::query()->create([
            'order_number' => 'ORD-FAIL',
            'user_id' => $customer->id,
            'status' => Order::STATUS_PAYMENT_FAILED,
            'subtotal_cents' => 4900,
            'total_cents' => 4900,
            'currency' => 'USD',
            'failure_reason' => 'Insufficient funds',
        ]);

        $paidOrder = Order::query()->create([
            'order_number' => 'ORD-PAID',
            'user_id' => $customer->id,
            'status' => Order::STATUS_PAID,
            'subtotal_cents' => 4900,
            'total_cents' => 4900,
            'currency' => 'USD',
            'registered_domains' => ['example.com'],
            'renews_at' => now()->addYear(),
            'paid_at' => now(),
        ]);
        OrderItem::query()->create([
            'order_id' => $paidOrder->id,
            'product_id' => $product->id,
            'product_version_id' => $version->id,
            'unit_price_cents' => 4900,
            'quantity' => 1,
        ]);

        $this->actingAs($customer)
            ->get('/portal')
            ->assertOk()
            ->assertSee('Insufficient funds')
            ->assertSee('example.com')
            ->assertSee('Download pro-seo-1.0.0.zip');

        // Failed order download is denied and audited.
        $this->actingAs($customer)
            ->get(route('portal.download', [$failedOrder, $asset]))
            ->assertForbidden();

        $this->assertDatabaseHas('download_audit_logs', [
            'user_id' => $customer->id,
            'order_id' => $failedOrder->id,
            'status' => 'denied',
        ]);

        // Paid order download succeeds and is audited.
        $this->actingAs($customer)
            ->get(route('portal.download', [$paidOrder, $asset]))
            ->assertOk();

        $this->assertDatabaseHas('download_audit_logs', [
            'user_id' => $customer->id,
            'order_id' => $paidOrder->id,
            'status' => 'allowed',
        ]);
    }
}
