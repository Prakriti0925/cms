<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Enums\Role;
use App\Filament\Pages\MarketplaceBrowser;
use App\Licensing\Models\LicenseCache;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class MarketplaceBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_marketplace_browser_renders_purchase_and_install_ctas_based_on_entitlement(): void
    {
        config()->set('cms.marketplace_url', 'http://127.0.0.1:8001');

        $admin = User::factory()->create(['role' => Role::Administrator]);

        LicenseCache::query()->create([
            'product_slug' => 'pro-blocks-pack',
            'license_key' => 'LIC-TEST-PRO',
            'license_key_fingerprint' => hash('sha256', 'LIC-TEST-PRO'),
            'ownership_status' => 'owned',
        ]);

        Http::fake([
            'http://127.0.0.1:8001/api/v1/catalog' => Http::response([
                'data' => [
                    [
                        'name' => 'Pro Blocks Pack',
                        'slug' => 'pro-blocks-pack',
                        'type' => 'module',
                        'summary' => 'Pro widgets',
                        'category' => 'Blocks',
                        'price_cents' => 7900,
                        'currency' => 'USD',
                        'product_url' => 'http://127.0.0.1:8001/products/pro-blocks-pack',
                        'checkout_url' => 'http://127.0.0.1:8001/checkout/pro-blocks-pack',
                        'latest_version' => '1.0.0',
                    ],
                    [
                        'name' => 'Apex Agency Theme',
                        'slug' => 'apex-agency-theme',
                        'type' => 'theme',
                        'summary' => 'Agency theme',
                        'category' => 'Themes',
                        'price_cents' => 4900,
                        'currency' => 'USD',
                        'product_url' => 'http://127.0.0.1:8001/products/apex-agency-theme',
                        'checkout_url' => 'http://127.0.0.1:8001/checkout/apex-agency-theme',
                        'latest_version' => '1.0.0',
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($admin);

        $expectedReturnUrl = urlencode(MarketplaceBrowser::getUrl(['purchased' => 'apex-agency-theme']));

        Livewire::test(MarketplaceBrowser::class)
            ->assertSet('syncError', null)
            ->assertSee('Install')
            ->assertSee('Purchase')
            ->assertSee('http://127.0.0.1:8001/checkout/apex-agency-theme?return_url='.$expectedReturnUrl);
    }

    public function test_returning_with_purchased_query_syncs_catalog_and_shows_pending_or_entitled_state(): void
    {
        config()->set('cms.marketplace_url', 'http://127.0.0.1:8001');

        $admin = User::factory()->create(['role' => Role::Administrator]);

        Http::fake([
            'http://127.0.0.1:8001/api/v1/catalog' => Http::response([
                'data' => [
                    [
                        'name' => 'Apex Agency Theme',
                        'slug' => 'apex-agency-theme',
                        'type' => 'theme',
                        'summary' => 'Agency theme',
                        'category' => 'Themes',
                        'price_cents' => 4900,
                        'currency' => 'USD',
                        'product_url' => 'http://127.0.0.1:8001/products/apex-agency-theme',
                        'checkout_url' => 'http://127.0.0.1:8001/checkout/apex-agency-theme',
                        'latest_version' => '1.0.0',
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->get(MarketplaceBrowser::getUrl(['purchased' => 'apex-agency-theme']))
            ->assertOk()
            ->assertSee('Apex Agency Theme')
            ->assertSee('Refresh Status');
    }

    public function test_marketplace_browser_surfaces_http_status_diagnostics_on_server_error(): void
    {
        config()->set('cms.marketplace_url', 'http://127.0.0.1:8001');

        $admin = User::factory()->create(['role' => Role::Administrator]);

        Http::fake([
            'http://127.0.0.1:8001/api/v1/catalog' => Http::response(['error' => 'Server error'], 500),
        ]);

        $this->actingAs($admin);

        Livewire::test(MarketplaceBrowser::class)
            ->assertSee('HTTP 500')
            ->assertSee('127.0.0.1:8001');
    }

    public function test_marketplace_browser_surfaces_connection_diagnostics_on_timeout(): void
    {
        config()->set('cms.marketplace_url', 'http://127.0.0.1:8001');

        $admin = User::factory()->create(['role' => Role::Administrator]);

        Http::fake(function () {
            throw new ConnectionException('cURL error 28: Operation timed out');
        });

        $this->actingAs($admin);

        Livewire::test(MarketplaceBrowser::class)
            ->assertSee('request timed out')
            ->assertSee('127.0.0.1:8001');
    }
}
