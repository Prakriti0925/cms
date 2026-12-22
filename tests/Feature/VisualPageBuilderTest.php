<?php

namespace Tests\Feature;

use App\Content\Models\Media;
use App\Content\Models\Page;
use App\Core\Enums\Role;
use App\Filament\Pages\VisualPageBuilder;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Schemas\PageForm;
use App\Models\User;
use App\PageBuilder\Models\BlockPreset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Tests\TestCase;

class VisualPageBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_visual_page_builder_tree_mutations_undo_redo_url_sanitization_and_publish(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $page = Page::query()->create([
            'title' => 'Landing Page',
            'slug' => 'landing-page',
            'status' => Page::STATUS_DRAFT,
            'author_id' => $admin->id,
            'document' => ['schema_version' => 1, 'blocks' => []],
        ]);

        $this->actingAs($admin)
            ->get("/admin/pages/{$page->id}/builder")
            ->assertOk()
            ->assertSee('Landing Page');

        Livewire::actingAs($admin)
            ->test(VisualPageBuilder::class, ['record' => $page])
            ->call('addBlock', 'hero')
            ->assertCount('blocks', 1)
            ->call('duplicateBlock', 0)
            ->assertCount('blocks', 2)
            ->call('undo')
            ->assertCount('blocks', 1)
            ->call('redo')
            ->assertCount('blocks', 2)
            ->call('deleteBlock', 1)
            ->assertCount('blocks', 1)
            ->set('blocks.0.data.cta_url', 'javascript:alert(1)')
            ->call('saveBlockAsPreset', 0)
            ->call('saveDraft')
            ->call('publish');

        $fresh = $page->fresh();
        $this->assertSame(Page::STATUS_PUBLISHED, $fresh->status);
        $this->assertSame('#', $fresh->document['blocks'][0]['data']['cta_url']);
        $this->assertDatabaseHas('block_presets', ['block_type' => 'hero']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'page.builder_draft_saved']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'page.published']);
    }

    public function test_author_cannot_open_other_authors_page_in_visual_builder(): void
    {
        $authorA = User::factory()->create(['role' => Role::Author]);
        $authorB = User::factory()->create(['role' => Role::Author]);

        $page = Page::query()->create([
            'title' => 'Author A Page',
            'slug' => 'author-a-page',
            'status' => Page::STATUS_DRAFT,
            'author_id' => $authorA->id,
        ]);

        $this->actingAs($authorB)
            ->get("/admin/pages/{$page->id}/builder")
            ->assertForbidden();

        $this->actingAs($authorA)
            ->get("/admin/pages/{$page->id}/builder")
            ->assertOk();
    }

    public function test_safe_url_rule_rejects_unsafe_and_control_char_obfuscated_schemes(): void
    {
        $rule = PageForm::safeUrlRule();

        foreach ([
            'javascript:alert(1)',
            'DATA:text/html,<script>',
            'vbscript:msgbox(1)',
            'file:///etc/passwd',
            "\x00\x09javascript:alert(1)",
        ] as $unsafe) {
            $validator = Validator::make(['url' => $unsafe], ['url' => [$rule]]);
            $this->assertTrue($validator->fails(), "Expected unsafe URL to fail: {$unsafe}");
        }

        foreach (['/about', 'https://example.com', '#section'] as $safe) {
            $validator = Validator::make(['url' => $safe], ['url' => [$rule]]);
            $this->assertFalse($validator->fails(), "Expected safe URL to pass: {$safe}");
        }
    }

    public function test_out_of_bounds_tree_operations_and_undo_redo_clamp_safely(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $page = Page::query()->create([
            'title' => 'Bounds Test',
            'slug' => 'bounds-test',
            'status' => Page::STATUS_DRAFT,
            'author_id' => $admin->id,
            'document' => ['schema_version' => 1, 'blocks' => []],
        ]);

        Livewire::actingAs($admin)
            ->test(VisualPageBuilder::class, ['record' => $page])
            ->call('undo')
            ->call('redo')
            ->call('moveBlock', -1, 5)
            ->call('duplicateBlock', 99)
            ->call('deleteBlock', -5)
            ->assertCount('blocks', 0)
            ->call('addBlock', 'text')
            ->assertDispatched('builder-blocks-updated')
            ->call('moveBlock', 0, 99)
            ->call('deleteBlock', 99)
            ->assertCount('blocks', 1);
    }

    public function test_builder_blocks_updated_event_syncs_into_edit_page_and_preserves_schema_version(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $page = Page::query()->create([
            'title' => 'Sync Test',
            'slug' => 'sync-test',
            'status' => Page::STATUS_DRAFT,
            'author_id' => $admin->id,
            'schema_version' => 1,
            'document' => ['schema_version' => 1, 'blocks' => []],
        ]);

        $preset = BlockPreset::query()->create([
            'name' => 'Detached Banner',
            'block_type' => 'cta',
            'schema_version' => 1,
            'sync_mode' => BlockPreset::SYNC_DETACHED,
            'data' => ['heading' => 'Snapshotted CTA', 'button_label' => 'Go', 'button_url' => '/go'],
        ]);

        $syncedBlocks = [
            [
                'type' => 'preset',
                'schema_version' => 1,
                'preset_id' => $preset->id,
                'sync_mode' => BlockPreset::SYNC_DETACHED,
                'data' => [],
            ],
        ];

        $this->actingAs($admin)
            ->get("/admin/pages/{$page->id}/edit")
            ->assertOk()
            ->assertSee('embedded-visual-builder-', false)
            ->assertSee('Open Visual Builder', false);

        Livewire::actingAs($admin)
            ->test(EditPage::class, ['record' => $page->getRouteKey()])
            ->call('syncBuilderBlocks', $syncedBlocks, 1)
            ->assertSet('data.document.schema_version', 1)
            ->assertCount('data.document.blocks', 1);

        $snapshotted = VisualPageBuilder::snapshotDetachedPresets($syncedBlocks);
        $this->assertSame('cta', $snapshotted[0]['type']);
        $this->assertSame('Snapshotted CTA', $snapshotted[0]['data']['heading']);
    }

    public function test_wire_sort_and_reorder_blocks_clamp_bounds_and_preserve_undo_redo(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $page = Page::query()->create([
            'title' => 'Sort Test',
            'slug' => 'sort-test',
            'status' => Page::STATUS_DRAFT,
            'author_id' => $admin->id,
            'document' => ['schema_version' => 1, 'blocks' => []],
        ]);

        Livewire::actingAs($admin)
            ->test(VisualPageBuilder::class, ['record' => $page, 'embedded' => true])
            ->assertNotDispatched('builder-blocks-updated')
            ->call('addBlock', 'hero')
            ->call('addBlock', 'text')
            ->call('sortBlock', 0, 1)
            ->assertSet('blocks.0.type', 'text')
            ->assertSet('blocks.1.type', 'hero')
            ->assertDispatched('builder-blocks-updated')
            ->call('undo')
            ->assertSet('blocks.0.type', 'hero')
            ->call('redo')
            ->assertSet('blocks.0.type', 'text')
            ->call('sortBlock', 99, -5)
            ->assertCount('blocks', 2)
            ->call('insertBlockAt', 'cta', 1)
            ->assertCount('blocks', 3)
            ->assertSet('blocks.1.type', 'cta')
            ->assertSet('selectedIndex', 1)
            ->call('updateBlockField', 1, 'heading', 'Inline Canvas Edit')
            ->assertSet('blocks.1.data.heading', 'Inline Canvas Edit')
            ->call('updateBlockField', 1, 'description', '<p>Clean</p><script>alert(1)</script>')
            ->assertSet('blocks.1.data.description', '<p>Clean</p>');
    }

    public function test_rich_text_sanitization_and_media_picker_selection(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $media = Media::query()->create([
            'disk' => 'public',
            'path' => 'media/sample.jpg',
            'filename' => 'sample.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 1024,
            'uploaded_by' => $admin->id,
        ]);

        $sanitized = VisualPageBuilder::sanitizeRichText(
            '<p>Hello <strong>world</strong> {{ site.name }}</p><div style="position:fixed">X</div><script>alert(1)</script><a href="javascript:evil()" onclick="steal()">Bad</a><a href="https://example.com">Good</a>'
        );

        $this->assertStringContainsString('<p>Hello <strong>world</strong> {{ site.name }}</p>', $sanitized);
        $this->assertStringContainsString('<a href="https://example.com">Good</a>', $sanitized);
        $this->assertStringNotContainsString('<script>', $sanitized);
        $this->assertStringNotContainsString('onclick', $sanitized);
        $this->assertStringNotContainsString('position:fixed', $sanitized);
        $this->assertStringNotContainsString('javascript:', $sanitized);

        $page = Page::query()->create([
            'title' => 'Media Test',
            'slug' => 'media-test',
            'status' => Page::STATUS_DRAFT,
            'author_id' => $admin->id,
            'document' => ['schema_version' => 1, 'blocks' => []],
        ]);

        Livewire::actingAs($admin)
            ->test(VisualPageBuilder::class, ['record' => $page])
            ->call('addBlock', 'hero')
            ->call('addBlock', 'text')
            ->call('selectBlock', 1)
            ->call('reorderBlocks', [1, 0])
            ->assertSet('selectedIndex', 0)
            ->assertSet('blocks.0.type', 'text')
            ->set('blocks.0.data.heading', 'Edited Heading')
            ->call('commitInspectorChange')
            ->call('commitInspectorChange') // Duplicate snapshot ignored
            ->call('undo')
            ->assertSet('blocks.0.data.heading', '')
            ->call('redo')
            ->assertSet('blocks.0.data.heading', 'Edited Heading')
            ->call('selectMedia', 'media_url', $media->id)
            ->assertSet('blocks.0.data.media_url', '/storage/media/sample.jpg');
    }
}
