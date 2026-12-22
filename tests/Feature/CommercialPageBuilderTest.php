<?php

namespace Tests\Feature;

use App\Content\Models\Media;
use App\Content\Models\Page;
use App\Core\Enums\Role;
use App\Filament\Pages\VisualPageBuilder;
use App\Models\User;
use App\PageBuilder\BlockRegistry;
use App\PageBuilder\BlockStyleHelper;
use App\PageBuilder\Models\BlockPreset;
use App\PageBuilder\PageRenderer;
use App\PageBuilder\PatternRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class CommercialPageBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_registries_drive_widgets_patterns_and_stable_uuids_with_legacy_compat(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);

        // Legacy page with blocks lacking `id` UUIDs.
        $page = Page::query()->create([
            'title' => 'Legacy Page',
            'slug' => 'legacy-page',
            'status' => Page::STATUS_DRAFT,
            'author_id' => $admin->id,
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    ['type' => 'text', 'schema_version' => 1, 'data' => ['body' => '<p>Legacy</p>']],
                ],
            ],
        ]);

        $this->assertGreaterThanOrEqual(23, count(app(BlockRegistry::class)->all()));
        $this->assertNotNull(app(PatternRegistry::class)->get('landing_hero_cta'));

        $component = Livewire::actingAs($admin)
            ->test(VisualPageBuilder::class, ['record' => $page]);

        // Legacy block got a stable UUID on normalize.
        $legacyId = $component->get('blocks.0.id');
        $this->assertNotEmpty($legacyId);

        // Duplicating generates a fresh distinct UUID.
        $component->call('duplicateBlock', 0);
        $dupId = $component->get('blocks.1.id');
        $this->assertNotEmpty($dupId);
        $this->assertNotSame($legacyId, $dupId);

        // Mid-canvas insertBlockAt() positions cleanly with UUID.
        $component->call('insertBlockAt', 'heading', 1);
        $this->assertSame('heading', $component->get('blocks.1.type'));
        $this->assertNotEmpty($component->get('blocks.1.id'));

        // PatternRegistry drives insertPatternAt() at a specific position.
        $component->call('insertPatternAt', 'landing_hero_cta', 1);
        $this->assertCount(5, $component->get('blocks'));
        $this->assertSame('hero', $component->get('blocks.1.type'));

        // UUID-based sortBlock() reorders by block id cleanly.
        $firstUuid = $component->get('blocks.0.id');
        $component->call('sortBlock', $firstUuid, 2);
        $this->assertSame($firstUuid, $component->get('blocks.2.id'));
    }

    public function test_detach_preset_snapshots_data_and_switches_sync_mode(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $preset = BlockPreset::query()->create([
            'name' => 'Global CTA',
            'block_type' => 'cta',
            'schema_version' => 1,
            'sync_mode' => BlockPreset::SYNC_LINKED,
            'data' => ['heading' => 'Linked Heading', 'button_label' => 'Go', 'button_url' => '/go'],
        ]);

        $page = Page::query()->create([
            'title' => 'Preset Page',
            'slug' => 'preset-page',
            'status' => Page::STATUS_DRAFT,
            'author_id' => $admin->id,
            'document' => ['schema_version' => 1, 'blocks' => []],
        ]);

        Livewire::actingAs($admin)
            ->test(VisualPageBuilder::class, ['record' => $page])
            ->call('insertPreset', $preset->id)
            ->assertSet('blocks.0.sync_mode', BlockPreset::SYNC_LINKED)
            ->call('detachPreset', 0)
            ->assertSet('blocks.0.sync_mode', BlockPreset::SYNC_DETACHED)
            ->assertSet('blocks.0.data.heading', 'Linked Heading');
    }

    public function test_block_style_helper_sanitizes_css_and_generates_wrapper_classes(): void
    {
        $css = BlockStyleHelper::toInlineCss([
            'text_color' => '#0f172a',
            'background' => 'expression(alert(1))',
            'padding' => '2rem; background: url(javascript:evil)',
            'max_width' => 'narrow',
        ]);

        $this->assertStringContainsString('color: #0f172a', $css);
        $this->assertStringContainsString('max-width: 42rem', $css);
        $this->assertStringNotContainsString('expression', $css);
        $this->assertStringNotContainsString('javascript:', $css);

        $classes = BlockStyleHelper::toWrapperClasses([
            'max_width' => 'wide',
            'hide_on_mobile' => true,
            'hide_on_desktop' => true,
        ]);

        $this->assertSame(['cms-max-w-wide', 'cms-hide-mobile', 'cms-hide-desktop'], $classes);
    }

    public function test_media_search_filters_library_results(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        Media::query()->create(['disk' => 'public', 'path' => 'media/alpha-hero.jpg', 'filename' => 'alpha-hero.jpg', 'size_bytes' => 100]);
        Media::query()->create(['disk' => 'public', 'path' => 'media/beta-logo.png', 'filename' => 'beta-logo.png', 'size_bytes' => 100]);

        $page = Page::query()->create(['title' => 'Media Search', 'slug' => 'media-search', 'author_id' => $admin->id]);

        $component = Livewire::actingAs($admin)
            ->test(VisualPageBuilder::class, ['record' => $page])
            ->set('mediaSearch', 'beta');

        $media = $component->instance()->availableMedia;
        $this->assertCount(1, $media);
        $this->assertSame('beta-logo.png', $media[0]['filename']);
    }

    public function test_page_renderer_batches_linked_presets_without_n_plus_one_queries(): void
    {
        $p1 = BlockPreset::query()->create(['name' => 'P1', 'block_type' => 'cta', 'schema_version' => 1, 'sync_mode' => BlockPreset::SYNC_LINKED, 'data' => ['heading' => 'One', 'button_label' => 'A', 'button_url' => '/a']]);
        $p2 = BlockPreset::query()->create(['name' => 'P2', 'block_type' => 'cta', 'schema_version' => 1, 'sync_mode' => BlockPreset::SYNC_LINKED, 'data' => ['heading' => 'Two', 'button_label' => 'B', 'button_url' => '/b']]);
        $p3 = BlockPreset::query()->create(['name' => 'P3', 'block_type' => 'cta', 'schema_version' => 1, 'sync_mode' => BlockPreset::SYNC_LINKED, 'data' => ['heading' => 'Three', 'button_label' => 'C', 'button_url' => '/c']]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $html = app(PageRenderer::class)->render([
            'schema_version' => 1,
            'blocks' => [
                ['type' => 'cta', 'schema_version' => 1, 'preset_id' => $p1->id, 'sync_mode' => BlockPreset::SYNC_LINKED, 'data' => []],
                ['type' => 'cta', 'schema_version' => 1, 'preset_id' => $p2->id, 'sync_mode' => BlockPreset::SYNC_LINKED, 'data' => []],
                ['type' => 'cta', 'schema_version' => 1, 'preset_id' => $p3->id, 'sync_mode' => BlockPreset::SYNC_LINKED, 'data' => []],
            ],
        ]);

        $presetQueries = collect(DB::getQueryLog())
            ->filter(fn (array $q): bool => str_contains($q['query'], 'block_presets'))
            ->count();

        DB::disableQueryLog();

        $this->assertSame(1, $presetQueries);
        $this->assertStringContainsString('One', $html);
        $this->assertStringContainsString('Two', $html);
        $this->assertStringContainsString('Three', $html);
    }

    public function test_page_controller_caches_rendered_html_and_invalidates_on_linked_preset_update(): void
    {
        $preset = BlockPreset::query()->create([
            'name' => 'Cached CTA',
            'block_type' => 'cta',
            'schema_version' => 1,
            'sync_mode' => BlockPreset::SYNC_LINKED,
            'data' => ['heading' => 'Initial Cached CTA', 'button_label' => 'Go', 'button_url' => '/go'],
        ]);

        Page::query()->create([
            'title' => 'Cached Page',
            'slug' => 'cached-page',
            'status' => Page::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    ['type' => 'cta', 'schema_version' => 1, 'preset_id' => $preset->id, 'sync_mode' => BlockPreset::SYNC_LINKED, 'data' => []],
                ],
            ],
        ]);

        $this->get('/cached-page')->assertOk()->assertSee('Initial Cached CTA');

        // Updating the linked preset busts the cache token automatically.
        $preset->update(['data' => ['heading' => 'Updated Cached CTA', 'button_label' => 'Go', 'button_url' => '/go']]);

        $this->get('/cached-page')->assertOk()->assertSee('Updated Cached CTA');
    }
}
