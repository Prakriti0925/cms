<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketplaceBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_marketplace_displays_buyable_products_with_prices(): void
    {
        Http::fake([
            '*/api/v1/catalog' => Http::response([
                'data' => [[
                    'name' => 'Pro Blocks Pack',
                    'slug' => 'pro-blocks-pack',
                    'type' => 'module',
                    'summary' => 'Six conversion-ready blocks.',
                    'category' => 'Blocks',
                    'price_cents' => 4900,
                    'currency' => 'USD',
                    'product_url' => 'https://marketplace.test/products/pro-blocks-pack',
                    'latest_version' => '1.4.0',
                ]],
            ], 200),
        ]);

        $admin = User::factory()->create(['role' => Role::Administrator]);

        $this->actingAs($admin)
            ->get('/admin/marketplace-browser')
            ->assertOk()
            ->assertSee('Available to buy')
            ->assertSee('Pro Blocks Pack')
            ->assertSee('Blocks')
            ->assertSee('USD 49.00')
            ->assertSee('Latest v1.4.0')
            ->assertSee('View product')
            ->assertSee('https://marketplace.test/products/pro-blocks-pack', false);
    }
}
