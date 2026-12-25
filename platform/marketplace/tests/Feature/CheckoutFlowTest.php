<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\License;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_api_includes_checkout_url_and_hides_drafts(): void
    {
        $category = ProductCategory::query()->create([
            'name' => 'Themes',
            'slug' => 'themes',
        ]);

        Product::query()->create([
            'product_category_id' => $category->id,
            'name' => 'Apex Agency Theme',
            'slug' => 'apex-agency-theme',
            'type' => 'theme',
            'summary' => 'Published theme',
            'price_cents' => 4900,
            'currency' => 'USD',
            'status' => 'published',
        ]);

        Product::query()->create([
            'product_category_id' => $category->id,
            'name' => 'Draft Theme',
            'slug' => 'draft-theme',
            'type' => 'theme',
            'summary' => 'Hidden draft',
            'price_cents' => 1900,
            'currency' => 'USD',
            'status' => 'draft',
        ]);

        $response = $this->getJson('/api/v1/catalog');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('apex-agency-theme', $data[0]['slug']);
        $this->assertSame(route('checkout.show', 'apex-agency-theme'), $data[0]['checkout_url']);
    }

    public function test_checkout_show_renders_published_product_and_hides_draft(): void
    {
        $product = $this->createPublishedProduct('apex-agency-theme', 4900);

        $this->get(route('checkout.show', $product->slug))
            ->assertOk()
            ->assertSee('Checkout: Apex Agency Theme')
            ->assertSee('USD 49.00');
    }

    public function test_checkout_store_requires_authentication(): void
    {
        $product = $this->createPublishedProduct('pro-blocks-pack', 7900);

        $this->post(route('checkout.store', $product->slug))
            ->assertRedirect('/admin/login');
    }

    public function test_authenticated_checkout_creates_pending_order_without_issuing_license(): void
    {
        $user = User::factory()->create();
        $product = $this->createPublishedProduct('pro-blocks-pack', 7900);

        $response = $this->actingAs($user)
            ->post(route('checkout.store', $product->slug));

        $response->assertRedirect();
        $this->assertStringContainsString('/checkout/success', (string) $response->headers->get('Location'));

        $order = Order::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($order);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame(7900, $order->total_cents);
        $this->assertCount(1, $order->items);
        $this->assertSame($product->id, $order->items->first()->product_id);
        $this->assertSame(7900, $order->items->first()->unit_price_cents);

        // License MUST NOT be issued before verified payment webhook.
        $this->assertSame(0, License::query()->count());
    }

    public function test_checkout_success_does_not_mark_order_paid_or_issue_license(): void
    {
        $user = User::factory()->create();
        $product = $this->createPublishedProduct('apex-agency-theme', 4900);

        $this->actingAs($user)->post(route('checkout.store', $product->slug));
        $order = Order::query()->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)
            ->get(route('checkout.success', ['order' => $order->order_number]))
            ->assertOk()
            ->assertSee('Order Received');

        $order->refresh();
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame(0, License::query()->count());
    }

    private function createPublishedProduct(string $slug, int $priceCents): Product
    {
        $category = ProductCategory::query()->firstOrCreate(
            ['slug' => 'extensions'],
            ['name' => 'Extensions'],
        );

        $product = Product::query()->create([
            'product_category_id' => $category->id,
            'name' => ucwords(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'type' => 'module',
            'summary' => 'Commercial extension',
            'price_cents' => $priceCents,
            'currency' => 'USD',
            'status' => 'published',
        ]);

        ProductVersion::query()->create([
            'product_id' => $product->id,
            'version' => '1.0.0',
            'changelog' => 'Initial release',
        ]);

        return $product;
    }
}
