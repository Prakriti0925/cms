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
            ->assertSee('cms-builder', false);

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
