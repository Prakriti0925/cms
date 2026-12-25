<?php

namespace Database\Seeders;

use App\Models\DownloadAuditLog;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductAsset;
use App\Models\ProductCategory;
use App\Models\ProductVersion;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the marketplace database with realistic sample data.
     */
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@marketplace.local'],
            [
                'name' => 'Marketplace Admin',
                'password' => 'password',
                'is_admin' => true,
                'email_verified_at' => now(),
            ],
        );

        $alice = User::query()->updateOrCreate(
            ['email' => 'alice@agency.test'],
            [
                'name' => 'Alice Chen',
                'password' => 'password',
                'is_admin' => false,
                'email_verified_at' => now(),
            ],
        );

        $bob = User::query()->updateOrCreate(
            ['email' => 'bob@studio.test'],
            [
                'name' => 'Bob Rivera',
                'password' => 'password',
                'is_admin' => false,
                'email_verified_at' => now(),
            ],
        );

        // Categories
        $themesCat = ProductCategory::query()->updateOrCreate(
            ['slug' => 'themes'],
            ['name' => 'Themes', 'description' => 'Accessible, token-driven Blade themes.'],
        );

        $blocksCat = ProductCategory::query()->updateOrCreate(
            ['slug' => 'block-packs'],
            ['name' => 'Block Packs', 'description' => 'Reusable Page Builder block collections.'],
        );

        $modulesCat = ProductCategory::query()->updateOrCreate(
            ['slug' => 'modules'],
            ['name' => 'Modules', 'description' => 'First-party functional CMS extensions.'],
        );

        // Products + Versions + Assets
        $apexTheme = Product::query()->updateOrCreate(
            ['slug' => 'apex-agency-theme'],
            [
                'product_category_id' => $themesCat->id,
                'name' => 'Apex Agency Theme',
                'type' => 'theme',
                'summary' => 'Token-driven, accessible theme built for digital agencies.',
                'description' => 'Includes responsive navigation, semantic landmarks, and full Design Studio preview support.',
                'price_cents' => 7900,
                'currency' => 'USD',
                'status' => 'published',
                'compatibility_matrix' => ['cms' => '^1.0', 'php' => '^8.3', 'theme_contract' => '^1.0'],
            ],
        );

        $apexV1 = ProductVersion::query()->updateOrCreate(
            ['product_id' => $apexTheme->id, 'version' => '1.0.0'],
            [
                'changelog' => 'Initial flagship release with semantic landmarks and CSS custom property tokens.',
                'compatibility' => ['cms' => '^1.0', 'php' => '^8.3'],
                'is_active' => true,
                'released_at' => now()->subDays(10),
            ],
        );

        $apexAsset = ProductAsset::query()->updateOrCreate(
            ['product_version_id' => $apexV1->id, 'filename' => 'apex-agency-theme-1.0.0.zip'],
            [
                'disk' => 'local',
                'path' => 'releases/apex-agency-theme-1.0.0.zip',
                'size_bytes' => 48120,
                'sha256_checksum' => hash('sha256', 'apex-agency-theme-1.0.0.zip'),
                'signing_kid' => 'mkt-2026-01',
                'min_cms_version' => '1.0.0',
            ],
        );

        $proBlocks = Product::query()->updateOrCreate(
            ['slug' => 'pro-blocks-pack'],
            [
                'product_category_id' => $blocksCat->id,
                'name' => 'Pro Blocks Pack',
                'type' => 'block_pack',
                'summary' => 'Pricing tables, testimonials, FAQ accordions, and split hero blocks.',
                'description' => 'Four production-ready Page Builder blocks with schema versioning and graceful fallbacks.',
                'price_cents' => 4900,
                'currency' => 'USD',
                'status' => 'published',
                'compatibility_matrix' => ['cms' => '^1.0', 'php' => '^8.3'],
            ],
        );

        $blocksV1 = ProductVersion::query()->updateOrCreate(
            ['product_id' => $proBlocks->id, 'version' => '1.0.0'],
            [
                'changelog' => 'Added PricingBlock, TestimonialsBlock, FaqBlock, and HeroVariantBlock.',
                'compatibility' => ['cms' => '^1.0', 'php' => '^8.3'],
                'is_active' => true,
                'released_at' => now()->subDays(7),
            ],
        );

        ProductAsset::query()->updateOrCreate(
            ['product_version_id' => $blocksV1->id, 'filename' => 'pro-blocks-pack-1.0.0.zip'],
            [
                'disk' => 'local',
                'path' => 'releases/pro-blocks-pack-1.0.0.zip',
                'size_bytes' => 32400,
                'sha256_checksum' => hash('sha256', 'pro-blocks-pack-1.0.0.zip'),
                'signing_kid' => 'mkt-2026-01',
                'min_cms_version' => '1.0.0',
            ],
        );

        $seoSuite = Product::query()->updateOrCreate(
            ['slug' => 'seo-analytics-suite'],
            [
                'product_category_id' => $modulesCat->id,
                'name' => 'SEO & Analytics Suite',
                'type' => 'module',
                'summary' => 'Automated XML sitemaps, OpenGraph cards, and redirect manager.',
                'description' => 'Complete technical SEO toolkit for self-hosted CMS installations.',
                'price_cents' => 5900,
                'currency' => 'USD',
                'status' => 'published',
                'compatibility_matrix' => ['cms' => '^1.0', 'php' => '^8.3'],
            ],
        );

        ProductVersion::query()->updateOrCreate(
            ['product_id' => $seoSuite->id, 'version' => '1.0.0'],
            [
                'changelog' => 'Initial release with sitemap generator and redirect table.',
                'compatibility' => ['cms' => '^1.0', 'php' => '^8.3'],
                'is_active' => true,
                'released_at' => now()->subDays(3),
            ],
        );

        // Pro Template Library products
        $pageTemplatesCat = ProductCategory::query()->updateOrCreate(
            ['slug' => 'page-templates'],
            ['name' => 'Page Templates', 'description' => 'Complete page layouts for the Page Builder.'],
        );

        $templatesCat = ProductCategory::query()->updateOrCreate(
            ['slug' => 'templates'],
            ['name' => 'Templates', 'description' => 'Reusable site-wide header, footer, and utility templates.'],
        );

        $templateLibrary = [
            [
                'category' => $blocksCat,
                'type' => 'block',
                'label' => 'block',
                'price_cents' => 1900,
                'names' => [
                    'Hero Split Banner',
                    'Pricing Comparison',
                    'Testimonial Grid',
                    'FAQ Accordion',
                    'Feature Cards',
                    'Newsletter CTA',
                ],
            ],
            [
                'category' => $pageTemplatesCat,
                'type' => 'page',
                'label' => 'page',
                'price_cents' => 3900,
                'names' => [
                    'Agency Homepage',
                    'SaaS Landing Page',
                    'Product Launch',
                    'About & Team',
                    'Contact & Map',
                    'Case Study',
                ],
            ],
            [
                'category' => $templatesCat,
                'type' => 'template',
                'label' => 'template',
                'price_cents' => 1900,
                'names' => [
                    'Global Header',
                    'Global Footer',
                    'Single Post Layout',
                    'Blog Archive',
                    'Exit-Intent Popup',
                    '404 Page',
                ],
            ],
        ];

        foreach ($templateLibrary as $group) {
            foreach ($group['names'] as $name) {
                $product = Product::query()->updateOrCreate(
                    ['slug' => Str::slug($name)],
                    [
                        'product_category_id' => $group['category']->id,
                        'name' => $name,
                        'type' => $group['type'],
                        'summary' => 'Pro '.$group['label'].' for the CMS Page Builder.',
                        'description' => $name.' is a production-ready Pro '.$group['label'].' designed for the CMS Page Builder.',
                        'price_cents' => $group['price_cents'],
                        'currency' => 'USD',
                        'status' => 'published',
                        'compatibility_matrix' => ['cms' => '^1.0', 'php' => '^8.3'],
                    ],
                );

                ProductVersion::query()->updateOrCreate(
                    ['product_id' => $product->id, 'version' => '1.0.0'],
                    [
                        'changelog' => 'Initial release.',
                        'compatibility' => ['cms' => '^1.0', 'php' => '^8.3'],
                        'is_active' => true,
                        'released_at' => now()->subDays(2),
                    ],
                );
            }
        }

        // Order 1: Paid order for Alice + Payment + Licenses + Activation + Download Log
        $paidOrder = Order::query()->updateOrCreate(
            ['order_number' => 'ORD-2026-1001'],
            [
                'user_id' => $alice->id,
                'status' => Order::STATUS_PAID,
                'subtotal_cents' => 12800,
                'total_cents' => 12800,
                'currency' => 'USD',
                'registered_domains' => ['agency.example.com'],
                'renews_at' => now()->addYear(),
                'paid_at' => now()->subDays(5),
            ],
        );

        OrderItem::query()->updateOrCreate(
            ['order_id' => $paidOrder->id, 'product_id' => $apexTheme->id],
            ['product_version_id' => $apexV1->id, 'unit_price_cents' => 7900, 'quantity' => 1],
        );

        OrderItem::query()->updateOrCreate(
            ['order_id' => $paidOrder->id, 'product_id' => $proBlocks->id],
            ['product_version_id' => $blocksV1->id, 'unit_price_cents' => 4900, 'quantity' => 1],
        );

        Payment::query()->updateOrCreate(
            ['provider_event_id' => 'evt_seed_pay_1001'],
            [
                'order_id' => $paidOrder->id,
                'provider' => 'stripe',
                'provider_payment_id' => 'pi_seed_1001',
                'amount_cents' => 12800,
                'currency' => 'USD',
                'status' => 'succeeded',
                'processed_at' => now()->subDays(5),
            ],
        );

        $apexLicense = License::query()->updateOrCreate(
            ['license_key' => 'KEY-APEX-DEMO-1001'],
            [
                'license_id' => 'lic_apex_1001',
                'order_id' => $paidOrder->id,
                'product_id' => $apexTheme->id,
                'ownership_status' => License::OWNERSHIP_OWNED,
                'update_entitlement_status' => 'active',
                'update_expires_at' => now()->addYear(),
                'seat_limit' => 3,
                'grace_days' => 21,
            ],
        );

        LicenseActivation::query()->updateOrCreate(
            ['license_id' => $apexLicense->id, 'domain' => 'agency.example.com', 'instance_uuid' => 'inst_agency_01'],
            ['status' => 'active', 'activated_at' => now()->subDays(4), 'last_verified_at' => now()],
        );

        // Order 2: Failed payment order for Bob
        $failedOrder = Order::query()->updateOrCreate(
            ['order_number' => 'ORD-2026-1002'],
            [
                'user_id' => $bob->id,
                'status' => Order::STATUS_PAYMENT_FAILED,
                'subtotal_cents' => 5900,
                'total_cents' => 5900,
                'currency' => 'USD',
                'failure_reason' => 'Card declined — insufficient funds',
            ],
        );

        Payment::query()->updateOrCreate(
            ['provider_event_id' => 'evt_seed_pay_1002'],
            [
                'order_id' => $failedOrder->id,
                'provider' => 'stripe',
                'provider_payment_id' => 'pi_seed_1002',
                'amount_cents' => 5900,
                'currency' => 'USD',
                'status' => 'failed',
                'processed_at' => now()->subDays(2),
            ],
        );

        // Order 3: Refunded order for Bob
        $refundedOrder = Order::query()->updateOrCreate(
            ['order_number' => 'ORD-2026-1003'],
            [
                'user_id' => $bob->id,
                'status' => Order::STATUS_REFUNDED,
                'subtotal_cents' => 4900,
                'total_cents' => 4900,
                'currency' => 'USD',
                'paid_at' => now()->subDays(8),
                'refunded_at' => now()->subDays(1),
            ],
        );

        $refundPayment = Payment::query()->updateOrCreate(
            ['provider_event_id' => 'evt_seed_pay_1003'],
            [
                'order_id' => $refundedOrder->id,
                'provider' => 'stripe',
                'provider_payment_id' => 'pi_seed_1003',
                'amount_cents' => 4900,
                'currency' => 'USD',
                'status' => 'succeeded',
                'processed_at' => now()->subDays(8),
            ],
        );

        Refund::query()->updateOrCreate(
            ['provider_event_id' => 'evt_seed_ref_1003'],
            [
                'order_id' => $refundedOrder->id,
                'payment_id' => $refundPayment->id,
                'provider_refund_id' => 're_seed_1003',
                'amount_cents' => 4900,
                'reason' => 'Customer requested refund within 14 days',
                'status' => 'succeeded',
                'processed_at' => now()->subDays(1),
            ],
        );

        // Download Audit Logs
        if (DownloadAuditLog::query()->count() === 0) {
            DownloadAuditLog::query()->create([
                'user_id' => $alice->id,
                'order_id' => $paidOrder->id,
                'product_version_id' => $apexV1->id,
                'product_asset_id' => $apexAsset->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'SeededDemoClient/1.0',
                'status' => 'allowed',
            ]);

            DownloadAuditLog::query()->create([
                'user_id' => $bob->id,
                'order_id' => $failedOrder->id,
                'product_version_id' => $apexV1->id,
                'product_asset_id' => $apexAsset->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'SeededDemoClient/1.0',
                'status' => 'denied',
                'reason' => 'order_not_entitled',
            ]);
        }
    }
}
