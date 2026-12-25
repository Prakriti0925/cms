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

class CheckoutReturnUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_return_url_is_preserved_across_checkout_flow_and_rendered_on_success(): void
    {
        $user = User::factory()->create();
        $product = $this->createPublishedProduct('apex-agency-theme', 4900);
        $returnUrl = 'http://127.0.0.1:8000/admin/marketplace-browser?purchased=apex-agency-theme';

        $this->actingAs($user)
            ->get(route('checkout.show', ['product' => $product->slug, 'return_url' => $returnUrl]))
            ->assertOk()
            ->assertSee($returnUrl, false);

        $storeResponse = $this->actingAs($user)
            ->post(route('checkout.store', $product->slug));

        $storeResponse->assertRedirect();
        $order = Order::query()->where('user_id', $user->id)->firstOrFail();

        // Simulate webhook marking order paid.
        $order->update(['status' => Order::STATUS_PAID, 'paid_at' => now()]);

        $this->actingAs($user)
            ->get(route('checkout.success', ['order' => $order->order_number]))
            ->assertOk()
            ->assertSee('Return to CMS &amp; Install', false)
            ->assertSee($returnUrl, false);
    }

    public function test_disallowed_or_malicious_return_urls_are_rejected(): void
    {
        $user = User::factory()->create();
        $product = $this->createPublishedProduct('pro-blocks-pack', 7900);

        $badUrls = [
            'https://evil.example/admin/marketplace-browser',
            'javascript:alert(1)',
            '//evil.example/admin/marketplace-browser',
            'http://127.0.0.1:8000/not-allowed-path',
        ];

        foreach ($badUrls as $badUrl) {
            $this->actingAs($user)
                ->get(route('checkout.show', ['product' => $product->slug, 'return_url' => $badUrl]))
                ->assertOk()
                ->assertDontSee($badUrl, false);

            $this->actingAs($user)
                ->get(route('checkout.cancel', ['return_url' => $badUrl]))
                ->assertOk()
                ->assertDontSee('Back to CMS')
                ->assertDontSee($badUrl, false);
        }
    }

    public function test_guest_return_url_survives_login_and_checkout(): void
    {
        $user = User::factory()->create();
        $product = $this->createPublishedProduct('apex-agency-theme', 4900);
        $returnUrl = 'http://localhost:8000/admin/marketplace-browser?purchased=apex-agency-theme';

        // Guest visits checkout page with valid return_url (stored in session).
        $this->get(route('checkout.show', ['product' => $product->slug, 'return_url' => $returnUrl]))
            ->assertOk();

        // Guest attempts POST checkout -> redirected to login.
        $this->post(route('checkout.store', $product->slug))
            ->assertRedirect('/admin/login');

        // User logs in and completes checkout in the same session.
        $this->actingAs($user)
            ->post(route('checkout.store', $product->slug))
            ->assertRedirect();

        $order = Order::query()->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)
            ->get(route('checkout.success', ['order' => $order->order_number]))
            ->assertOk()
            ->assertSee('Return to CMS &amp; Install', false)
            ->assertSee($returnUrl, false);
    }

    public function test_checkout_success_never_marks_order_paid_or_issues_license_before_webhook(): void
    {
        $user = User::factory()->create();
        $product = $this->createPublishedProduct('pro-blocks-pack', 7900);
        $returnUrl = 'http://127.0.0.1:8000/admin/marketplace-browser?purchased=pro-blocks-pack';

        $this->actingAs($user)
            ->post(route('checkout.store', $product->slug), ['return_url' => $returnUrl])
            ->assertRedirect();

        $order = Order::query()->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)
            ->get(route('checkout.success', ['order' => $order->order_number]))
            ->assertOk()
            ->assertSee('Confirming your payment...');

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
