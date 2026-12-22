<?php

namespace Tests\Feature;

use App\Content\Models\Page;
use App\Core\Enums\Role;
use App\Core\Models\SiteSetting;
use App\Filament\Pages\DesignStudio;
use App\Models\User;
use App\PageBuilder\Models\BlockPreset;
use App\PageBuilder\PageRenderer;
use App\PageBuilder\PresetSnapshotter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisualBuilderStudioTest extends TestCase
{
    use RefreshDatabase;

    public function test_preset_snapshotter_preserves_schema_version_and_snapshots_detached_presets(): void
    {
        $preset = BlockPreset::query()->create([
            'name' => 'Promo Banner',
            'block_type' => 'cta',
            'schema_version' => 1,
            'sync_mode' => BlockPreset::SYNC_DETACHED,
            'data' => [
                'heading' => 'Original Preset Heading',
                'button_label' => 'Buy Now',
                'button_url' => '/pricing',
            ],
        ]);

        $snapshotter = app(PresetSnapshotter::class);

        $doc = $snapshotter->snapshotDocument([
            'schema_version' => 1,
            'blocks' => [
                [
                    'type' => 'preset',
                    'data' => [
                        'preset_id' => $preset->id,
                        'sync_mode' => BlockPreset::SYNC_DETACHED,
                    ],
                ],
            ],
        ]);

        $this->assertSame(1, $doc['schema_version']);
        $this->assertSame('cta', $doc['blocks'][0]['type']);
        $this->assertSame('Original Preset Heading', $doc['blocks'][0]['data']['heading']);

        // Mutating or deleting the preset afterwards does NOT affect the detached snapshot.
        $preset->update(['data' => ['heading' => 'Mutated Heading', 'button_label' => 'X', 'button_url' => '/x']]);
        $preset->delete();

        $html = app(PageRenderer::class)->render($doc);
        $this->assertStringContainsString('Original Preset Heading', $html);
    }

    public function test_page_renderer_applies_per_block_styles_and_motion_safely(): void
    {
        $html = app(PageRenderer::class)->render([
            'schema_version' => 1,
            'blocks' => [
                [
                    'type' => 'text',
                    'schema_version' => 1,
                    'data' => [
                        'heading' => 'Styled Block',
                        'body' => 'Body copy',
                        'motion' => 'fade_up',
                        'style' => [
                            'padding' => '2rem',
                            'alignment' => 'center',
                            'background' => '#f8fafc',
                        ],
                    ],
                ],
            ],
        ]);

        $this->assertStringContainsString('data-block-index="0"', $html);
        $this->assertStringContainsString('data-cms-motion="fade_up"', $html);
        $this->assertStringContainsString('text-align: center', $html);
        $this->assertStringContainsString('background-color: #f8fafc', $html);
    }

    public function test_design_studio_saves_draft_revision_without_mutating_published_page_or_settings(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $this->actingAs($admin);

        $page = Page::query()->create([
            'title' => 'Live Home',
            'slug' => 'home',
            'status' => Page::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    ['type' => 'hero', 'schema_version' => 1, 'data' => ['heading' => 'Live Published Heading']],
                ],
            ],
        ]);

        $studio = new DesignStudio;
        $studio->selectedPageId = $page->id;
        $studio->loadPageBlocks();
        $studio->draftBlocks[0]['data']['heading'] = 'Draft Studio Heading';
        $studio->primaryColor = '#dc2626';
        $studio->saveDraftRevision();

        // Live published page document and site_settings remain untouched.
        $this->assertSame('Live Published Heading', $page->fresh()->document['blocks'][0]['data']['heading']);
        $this->assertNull(SiteSetting::getValue('theme.tokens'));

        // Autosave revision was created with the draft blocks.
        $this->assertDatabaseHas('page_revisions', [
            'page_id' => $page->id,
            'is_autosave' => true,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'design_studio.draft_saved',
        ]);
    }
}
