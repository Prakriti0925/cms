<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_publishes_all_pro_template_library_products(): void
    {
        $this->seed(DatabaseSeeder::class);

        $slugs = [
            'hero-split-banner',
            'pricing-comparison',
            'testimonial-grid',
            'faq-accordion',
            'feature-cards',
            'newsletter-cta',
            'agency-homepage',
            'saas-landing-page',
            'product-launch',
            'about-team',
            'contact-map',
            'case-study',
            'global-header',
            'global-footer',
            'single-post-layout',
            'blog-archive',
            'exit-intent-popup',
            '404-page',
        ];

        foreach ($slugs as $slug) {
            $this->assertDatabaseHas('products', [
                'slug' => $slug,
                'status' => 'published',
            ]);
        }

        $this->assertDatabaseCount('products', 21);

        $this->getJson('/api/v1/catalog')
            ->assertOk()
            ->assertJsonCount(21, 'data')
            ->assertJsonFragment(['name' => 'Hero Split Banner', 'price_cents' => 1900])
            ->assertJsonFragment(['name' => 'Agency Homepage', 'price_cents' => 3900])
            ->assertJsonFragment(['name' => 'Global Header', 'price_cents' => 1900]);
    }
}
