<?php

namespace Tests\Feature;

use App\Content\Models\Page;
use App\Core\Enums\Role;
use App\Filament\Pages\VisualPageBuilder;
use App\Models\User;
use App\PageBuilder\Models\BlockPreset;
use App\PageBuilder\PageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class BuilderCanvasTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(Role $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function makePage(array $overrides = []): Page
    {
        return Page::query()->create(array_merge([
            'title' => 'Canvas Test Page',
            'slug' => 'canvas-test-'.uniqid(),
            'status' => Page::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
            'schema_version' => 1,
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    [
                        'id' => 'blk-heading-1',
                        'type' => 'heading',
                        'schema_version' => 1,
                        'data' => ['heading' => 'Real Theme Heading', 'level' => 'h1'],
                    ],
                ],
            ],
        ], $overrides));
    }

    public function test_canvas_route_auth_and_security_headers(): void
    {
        $page = $this->makePage();

        // Unauthenticated -> 302 redirect
        $this->get(route('builder.canvas', $page))->assertRedirect();

        // Unauthorized Author (not owner) -> 403
        $otherAuthor = $this->makeUser(Role::Author);
        $this->actingAs($otherAuthor)
            ->get(route('builder.canvas', $page))
            ->assertForbidden();

        // Authorized Editor -> 200 with strict security headers
        $editor = $this->makeUser(Role::Editor);
        $response = $this->actingAs($editor)->get(route('builder.canvas', $page));

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'");
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_canvas_renders_real_theme_and_public_output_remains_pure(): void
    {
        $page = $this->makePage();
        $admin = $this->makeUser(Role::Administrator);

        // Builder canvas contains active theme header/footer + editor attributes + bridge
        $canvas = $this->actingAs($admin)->get(route('builder.canvas', $page));
        $canvas->assertOk()
            ->assertSee('<header class="cms-header"', false)
            ->assertSee('<footer class="cms-footer"', false)
            ->assertSee('data-cms-block-id="blk-heading-1"', false)
            ->assertSee('data-cms-editable="heading"', false)
            ->assertSee('cms-builder', false)
            ->assertSee('protocolVersion', false)
            ->assertSee('requestId', false);

        // Public PageController output contains NONE of the editor attributes or bridge script
        $public = $this->get('/'.$page->slug);
        $public->assertOk()
            ->assertSee('Real Theme Heading')
            ->assertDontSee('data-cms-block-id', false)
            ->assertDontSee('data-cms-editable', false)
            ->assertDontSee('cms-builder-rte-bar', false);

        // Signed DraftPreviewController output also stays pure
        $signedUrl = URL::temporarySignedRoute('pages.draft-preview', now()->addHour(), ['page' => $page->id]);
        $this->get($signedUrl)
            ->assertOk()
            ->assertDontSee('data-cms-block-id', false)
            ->assertDontSee('data-cms-editable', false);
    }

    public function test_livewire_actions_emit_sanitized_builder_canvas_sync(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $this->actingAs($admin);
        $page = $this->makePage();

        Livewire::test(VisualPageBuilder::class, ['record' => $page])
            ->call('insertBlockAt', 'text', 1)
            ->assertDispatched('builder-canvas-sync')
            ->call('updateBlockFieldById', 'blk-heading-1', 'heading', 'Updated Heading')
            ->assertSet('blocks.0.data.heading', 'Updated Heading')
            ->assertDispatched('builder-canvas-sync');
    }

    public function test_canvas_sync_patches_only_changed_blocks_and_supports_forced_full_snapshots(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $this->actingAs($admin);
        $page = $this->makePage([
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    [
                        'id' => 'blk-heading-1',
                        'type' => 'heading',
                        'schema_version' => 1,
                        'data' => ['heading' => 'First', 'level' => 'h1'],
                    ],
                    [
                        'id' => 'blk-text-1',
                        'type' => 'text',
                        'schema_version' => 1,
                        'data' => ['body' => '<p>Second</p>'],
                    ],
                ],
            ],
        ]);

        $component = Livewire::test(VisualPageBuilder::class, ['record' => $page]);

        // First sync after mount sends every block so the canvas can be primed.
        $component->call('selectBlockById', 'blk-text-1')
            ->assertDispatched('builder-canvas-sync', function (string $event, array $params): bool {
                return $params['full'] === false
                    && $params['order'] === ['blk-heading-1', 'blk-text-1']
                    && array_keys($params['blocks']) === ['blk-heading-1', 'blk-text-1'];
            });

        // Editing one block sends only that block's HTML.
        $component->call('updateBlockFieldById', 'blk-heading-1', 'heading', 'Only this changed')
            ->assertDispatched('builder-canvas-sync', function (string $event, array $params): bool {
                return $params['full'] === false
                    && $params['order'] === ['blk-heading-1', 'blk-text-1']
                    && array_keys($params['blocks']) === ['blk-heading-1']
                    && str_contains($params['blocks']['blk-heading-1'], 'Only this changed');
            });

        // A forced sync (used when the iframe finishes loading) sends everything.
        $component->call('dispatchCanvasSync', true)
            ->assertDispatched('builder-canvas-sync', function (string $event, array $params): bool {
                return $params['full'] === true
                    && array_keys($params['blocks']) === ['blk-heading-1', 'blk-text-1']
                    && is_string($params['html'])
                    && str_contains($params['html'], 'data-cms-block-id="blk-text-1"');
            });
    }

    public function test_render_block_html_matches_the_full_document_render(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $this->actingAs($admin);
        $page = $this->makePage();

        $renderer = app(PageRenderer::class);
        $context = ['page' => $page, 'editor_mode' => true];

        $blocks = $renderer->renderBlockHtml($page->document, $context);

        $this->assertSame([0], array_keys($blocks));
        $this->assertStringContainsString('data-cms-block-id="blk-heading-1"', $blocks[0]);
        $this->assertSame(implode("\n", $blocks), $renderer->render($page->document, $context));
    }

    public function test_silent_autosave_persists_a_revision(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $this->actingAs($admin);
        $page = $this->makePage([
            'status' => Page::STATUS_DRAFT,
            'published_at' => null,
        ]);

        Livewire::test(VisualPageBuilder::class, ['record' => $page])
            ->call('updateBlockFieldById', 'blk-heading-1', 'heading', 'Autosaved Heading')
            ->call('saveDraft', true);

        $fresh = $page->fresh();

        $this->assertSame(
            'Autosaved Heading',
            $fresh->draftDocument()['blocks'][0]['data']['heading'],
        );
        $this->assertSame(
            'Real Theme Heading',
            $fresh->document['blocks'][0]['data']['heading'],
        );
        $this->assertDatabaseHas('page_revisions', [
            'page_id' => $page->getKey(),
            'is_autosave' => true,
            'is_published' => false,
        ]);
    }

    public function test_undo_history_is_kept_out_of_the_livewire_payload(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $this->actingAs($admin);
        $page = $this->makePage();

        // Several edits so the history spans more than one snapshot.
        $component = Livewire::test(VisualPageBuilder::class, ['record' => $page])
            ->call('insertBlockAt', 'text', 1)
            ->call('updateBlockFieldById', 'blk-heading-1', 'heading', 'Changed')
            ->call('undo')
            ->call('redo');

        $snapshot = $component->snapshot;

        $this->assertArrayNotHasKey('history', $snapshot['data']);
        $this->assertArrayNotHasKey('historyIndex', $snapshot['data']);
        $this->assertSame('Changed', $component->get('blocks.0.data.heading'));
    }

    public function test_linked_preset_and_locks_emit_attributes_and_reject_inline_edits(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $this->actingAs($admin);

        $preset = BlockPreset::query()->create([
            'name' => 'Global Hero',
            'block_type' => 'heading',
            'schema_version' => 1,
            'sync_mode' => BlockPreset::SYNC_LINKED,
            'data' => ['heading' => 'Locked Global Heading', 'level' => 'h2'],
        ]);

        $page = $this->makePage([
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    [
                        'id' => 'linked-1',
                        'type' => 'heading',
                        'schema_version' => 1,
                        'preset_id' => $preset->id,
                        'sync_mode' => BlockPreset::SYNC_LINKED,
                        'locks' => ['move' => true, 'delete' => true],
                        'data' => ['heading' => 'Locked Global Heading', 'level' => 'h2'],
                    ],
                ],
            ],
        ]);

        $html = app(PageRenderer::class)->render($page->document, [
            'page' => $page,
            'editor_mode' => true,
        ]);

        $this->assertStringContainsString('data-cms-preset-linked="1"', $html);
        $this->assertStringContainsString('data-cms-locked="move,delete"', $html);

        // Inline edit on linked preset is rejected server-side
        Livewire::test(VisualPageBuilder::class, ['record' => $page])
            ->call('updateBlockFieldById', 'linked-1', 'heading', 'Hacked Heading')
            ->assertSet('blocks.0.data.heading', 'Locked Global Heading');
    }

    public function test_mode_switching_between_edit_and_preview_does_not_mutate_saved_document(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $this->actingAs($admin);
        $page = $this->makePage();
        $originalDoc = $page->document;

        Livewire::test(VisualPageBuilder::class, ['record' => $page])
            ->call('setMode', 'preview')
            ->assertSet('mode', 'preview')
            ->assertDispatched('builder-canvas-sync')
            ->call('setMode', 'edit')
            ->assertSet('mode', 'edit')
            ->assertDispatched('builder-canvas-sync');

        $this->assertSame($originalDoc, $page->fresh()->document);
    }
}
