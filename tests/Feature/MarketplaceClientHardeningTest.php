<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Enums\Role;
use App\Filament\Pages\MarketplaceBrowser;
use App\Licensing\LicenseManager;
use App\Licensing\MarketplaceCatalogValidator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

class MarketplaceClientHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_enforces_https_while_local_allows_http_and_rejects_invalid_schemes(): void
    {
        // Local allows http
        $this->assertSame('http://127.0.0.1:8001', LicenseManager::validateMarketplaceUrl('http://127.0.0.1:8001/', false));
        $this->assertSame('https://market.example.com', LicenseManager::validateMarketplaceUrl('https://market.example.com/', true));

        // Production rejects http
        try {
            LicenseManager::validateMarketplaceUrl('http://market.example.com', true);
            $this->fail('Expected InvalidArgumentException for HTTP in production');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('HTTPS', $e->getMessage());
        }

        // Unsupported scheme rejected everywhere
        $this->expectException(InvalidArgumentException::class);
        LicenseManager::validateMarketplaceUrl('javascript:alert(1)', false);
    }

    public function test_catalog_validator_filters_invalid_items_and_unsafe_urls(): void
    {
        $this->assertNull(MarketplaceCatalogValidator::sanitizeCatalog('not-an-array'));

        $clean = MarketplaceCatalogValidator::sanitizeCatalog([
            ['slug' => '', 'name' => 'Missing Slug'],
            ['slug' => 'bad slug!', 'name' => 'Invalid Slug'],
            [
                'slug' => 'valid-plugin',
                'name' => 'Valid Plugin',
                'version' => '1.2.0',
                'demo_url' => 'javascript:alert(1)',
                'featured_image' => 'https://cdn.example.com/img.png',
                'screenshots' => ['https://cdn.example.com/s1.png', 'data:text/html,evil'],
            ],
        ], requireHttps: true);

        $this->assertCount(1, $clean);
        $this->assertSame('valid-plugin', $clean[0]['slug']);
        $this->assertNull($clean[0]['demo_url']);
        $this->assertSame('https://cdn.example.com/img.png', $clean[0]['featured_image']);
        $this->assertSame(['https://cdn.example.com/s1.png'], $clean[0]['screenshots']);
    }

    public function test_catalog_caching_fallback_on_outage_and_invalid_response_protection(): void
    {
        Cache::flush();
        config(['cms.marketplace_url' => 'https://market.example.com']);

        Http::fake([
            'https://market.example.com/api/v1/catalog' => Http::sequence()
                ->push(['data' => [
                    ['slug' => 'seo-pro', 'name' => 'SEO Pro', 'type' => 'plugin', 'category' => 'SEO', 'is_free' => false, 'price_cents' => 4900, 'is_featured' => true],
                    ['slug' => 'free-hero', 'name' => 'Free Hero', 'type' => 'template', 'category' => 'Marketing', 'is_free' => true, 'price_cents' => 0],
                ]], 200)
                ->push(['data' => 'malformed'], 200)
                ->push([], 503),
        ]);

        $browser = new MarketplaceBrowser();
        $browser->syncCatalog();
        $this->assertSame('live', $browser->catalogSource);
        $this->assertCount(2, $browser->catalog);

        // Second sync without forceRefresh uses 10-minute cache (no extra HTTP call)
        $browser->syncCatalog();
        $this->assertSame('cached', $browser->catalogSource);

        // Force refresh with malformed response must NOT overwrite last-known-good cache
        $browser->refreshCatalog();
        $this->assertNotNull($browser->syncError);
        $this->assertSame('cached', $browser->catalogSource);
        $this->assertCount(2, $browser->catalog);

        // Force refresh during 503 outage preserves last-known-good catalog
        $browser->refreshCatalog();
        $this->assertSame('cached', $browser->catalogSource);
        $this->assertCount(2, $browser->catalog);

        // Search, filters, sorting, and product detail deep-link
        $browser->pricingFilter = 'free';
        $this->assertCount(1, $browser->filteredCatalog);
        $this->assertSame('free-hero', $browser->filteredCatalog[0]['slug']);

        $browser->pricingFilter = 'all';
        $browser->productSlug = 'seo-pro';
        $this->assertSame('SEO Pro', $browser->selectedProduct['name']);
    }

    public function test_marketplace_browser_requires_administrator_role(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $editor = User::factory()->create(['role' => Role::Editor]);

        $this->actingAs($admin);
        $this->assertTrue(MarketplaceBrowser::canAccess());

        $this->actingAs($editor);
        $this->assertFalse(MarketplaceBrowser::canAccess());
    }
}
