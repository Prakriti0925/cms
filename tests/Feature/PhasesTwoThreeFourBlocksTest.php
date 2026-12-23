<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Content\Models\Page;
use App\Licensing\Models\LicenseCache;
use App\Models\User;
use App\PageBuilder\PageHealthChecker;
use App\PageBuilder\PageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhasesTwoThreeFourBlocksTest extends TestCase
{
    use RefreshDatabase;

    public function test_editorial_molecules_render_toc_meta_bar_and_social_share(): void
    {
        $author = User::factory()->create(['name' => 'Alex Rivera']);
        $page = Page::query()->create([
            'title' => 'Deep Dive',
            'slug' => 'deep-dive',
            'status' => Page::STATUS_PUBLISHED,
            'published_at' => now()->subHour(),
            'author_id' => $author->id,
            'schema_version' => 1,
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    ['type' => 'table_of_contents', 'data' => ['title' => 'Contents', 'max_depth' => 'h3']],
                    ['type' => 'meta_bar', 'data' => ['show_author' => true, 'show_published' => true, 'show_read_time' => true]],
                    ['type' => 'heading', 'data' => ['heading' => 'First Section', 'level' => 'h2']],
                    ['type' => 'heading', 'data' => ['heading' => 'Sub Section', 'level' => 'h3']],
                    ['type' => 'social_share', 'data' => ['label' => 'Share:', 'show_x' => true, 'show_copy' => true]],
                ],
            ],
        ]);

        $html = app(PageRenderer::class)->render($page->document, ['page' => $page]);

        $this->assertStringContainsString('#first-section', $html);
        $this->assertStringContainsString('#sub-section', $html);
        $this->assertStringContainsString('Alex Rivera', $html);
        $this->assertStringContainsString('min read', $html);
        $this->assertStringContainsString('Copy Link', $html);
    }

    public function test_pro_blocks_pack_blocks_respect_entitlement_and_render_safely(): void
    {
        $doc = [
            'schema_version' => 1,
            'blocks' => [
                ['type' => 'carousel', 'data' => ['slides' => [['blocks' => []]], 'show_arrows' => true]],
                ['type' => 'pricing_table', 'data' => ['currency' => '$', 'plans' => [['name' => 'Agency', 'monthly_price' => '79', 'popular' => true, 'features' => ['Unlimited']]]]],
                ['type' => 'countdown', 'data' => ['mode' => 'fixed', 'target_datetime' => now()->addDay()->toIso8601String()]],
                ['type' => 'stat_counter', 'data' => ['mode' => 'progress', 'label' => 'Speed', 'percentage' => 98]],
                ['type' => 'star_rating', 'data' => ['rating' => 4.8, 'review_count' => 42, 'item_name' => 'CMS Pro', 'emit_schema' => true]],
                ['type' => 'map_embed', 'data' => ['provider' => 'openstreetmap', 'lat' => '37.7749', 'lng' => '-122.4194', 'title' => 'HQ Map']],
            ],
        ];

        $renderer = app(PageRenderer::class);

        // Unlicensed -> non-destructive semantic comments on public render
        $unlicensed = $renderer->render($doc, ['editor_mode' => false]);
        $this->assertStringContainsString('<!-- cms:block-unlicensed:pricing_table -->', $unlicensed);
        $this->assertStringNotContainsString('Agency', $unlicensed);

        // Licensed -> all 6 Pro blocks render cleanly
        LicenseCache::query()->create([
            'product_slug' => 'pro-blocks-pack',
            'license_key_fingerprint' => 'fp_pro',
            'ownership_status' => 'owned',
            'update_entitlement_status' => 'active',
            'activation_status' => 'active',
            'verified_at' => now(),
            'grace_until' => now()->addDays(21),
        ]);

        $licensed = $renderer->render($doc, ['editor_mode' => false]);
        $this->assertStringContainsString('cms-block--carousel', $licensed);
        $this->assertStringContainsString('Agency', $licensed);
        $this->assertStringContainsString('cms-block--countdown', $licensed);
        $this->assertStringContainsString('98%', $licensed);
        $this->assertStringContainsString('AggregateRating', $licensed);
        $this->assertStringContainsString('title="HQ Map"', $licensed);
        $this->assertStringContainsString('openstreetmap.org', $licensed);
    }

    public function test_page_health_checker_phase_four_rules(): void
    {
        $issues = app(PageHealthChecker::class)->check([
            ['type' => 'table_of_contents', 'data' => []],
            ['type' => 'heading', 'data' => ['level' => 'h2', 'heading' => 'Only One']],
            ['type' => 'breadcrumbs', 'data' => []],
            ['type' => 'map_embed', 'data' => ['title' => '']],
        ], 'Valid meta description', 'home');

        $codes = array_column($issues, 'code');
        $this->assertContains('toc_insufficient_headings', $codes);
        $this->assertContains('breadcrumbs_on_home', $codes);
        $this->assertContains('missing_embed_title', $codes);
    }
}
