<?php

namespace Tests\Feature;

use App\Content\Models\Page;
use App\Core\Enums\Role;
use App\Filament\Pages\VisualPageBuilder;
use App\Models\User;
use App\PageBuilder\BlockActionRegistry;
use App\PageBuilder\BrandKit;
use App\PageBuilder\PageHealthChecker;
use App\PageBuilder\PageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class AgencyVisualBuilderTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(Role $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function makePage(array $overrides = []): Page
    {
        return Page::query()->create(array_merge([
            'title' => 'Test Page',
            'slug' => 'test-page-'.uniqid(),
            'status' => Page::STATUS_DRAFT,
            'schema_version' => 1,
            'document' => ['schema_version' => 1, 'blocks' => []],
        ], $overrides));
    }

    public function test_cross_container_columns_move_and_self_nesting_rejection(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $this->actingAs($admin);

        $page = $this->makePage([
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    [
                        'id' => 'col-1',
                        'type' => 'columns',
                        'schema_version' => 1,
                        'data' => [
                            'layout' => '50-50',
                            'columns' => [
                                ['blocks' => []],
                                ['blocks' => []],
                            ],
                        ],
                    ],
                    [
                        'id' => 'txt-1',
                        'type' => 'text',
                        'schema_version' => 1,
                        'data' => ['heading' => 'Move me', 'body' => 'Hello'],
                    ],
                ],
            ],
        ]);

        // Move txt-1 into col-1 column 0
        $component = Livewire::test(VisualPageBuilder::class, ['record' => $page])
            ->call('moveBlockToContainer', 'txt-1', 'col-1', 0, 0);

        $blocks = $component->get('blocks');
        $this->assertCount(1, $blocks);
        $this->assertSame('txt-1', $blocks[0]['data']['columns'][0]['blocks'][0]['id']);

        // Reject moving col-1 into itself
        $component->call('moveBlockToContainer', 'col-1', 'col-1', 0, 0);
        $this->assertCount(1, $component->get('blocks'));
        $this->assertSame('col-1', $component->get('blocks')[0]['id']);
    }

    public function test_inline_image_upload_creates_media_and_binds_url(): void
    {
        Storage::fake('public');
        $admin = $this->makeUser(Role::Administrator);
        $this->actingAs($admin);

        $page = $this->makePage([
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    ['id' => 'img-1', 'type' => 'image', 'schema_version' => 1, 'data' => ['media_url' => '', 'alt' => '']],
                ],
            ],
        ]);

        $file = UploadedFile::fake()->image('hero.jpg', 800, 600);

        $component = Livewire::test(VisualPageBuilder::class, ['record' => $page])
            ->set('inlineUpload', $file)
            ->call('uploadInlineImage', 0, 'media_url');

        $url = $component->get('blocks.0.data.media_url');
        $this->assertStringStartsWith('/storage/media/', $url);
        $this->assertDatabaseHas('media', ['filename' => 'hero.jpg']);
    }

    public function test_signed_draft_preview_route_headers_and_invalid_signature(): void
    {
        $page = $this->makePage([
            'title' => 'Secret Draft',
            'status' => Page::STATUS_DRAFT,
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    ['id' => 'h-1', 'type' => 'heading', 'schema_version' => 1, 'data' => ['heading' => 'Draft Heading', 'level' => 'h1']],
                ],
            ],
        ]);

        // Unsigned request rejected with 403
        $this->get("/preview/pages/{$page->id}")->assertForbidden();

        // Valid signed URL succeeds with noindex + no-store + banner
        $signedUrl = URL::temporarySignedRoute('pages.draft-preview', now()->addHour(), ['page' => $page->id]);
        $response = $this->get($signedUrl);
        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Draft Preview')
            ->assertSee('Draft Heading');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        // Revision belonging to another page returns 404
        $otherPage = $this->makePage();
        $otherRev = $otherPage->createRevision(null, 'Other rev');
        $badRevUrl = URL::temporarySignedRoute('pages.draft-preview', now()->addHour(), [
            'page' => $page->id,
            'revision' => $otherRev->id,
        ]);
        $this->get($badRevUrl)->assertNotFound();
    }

    public function test_page_health_checker_catches_all_five_rules(): void
    {
        $checker = app(PageHealthChecker::class);

        $issues = $checker->check([
            ['type' => 'heading', 'data' => ['level' => 'h1', 'text' => 'First H1']],
            ['type' => 'heading', 'data' => ['level' => 'h1', 'text' => 'Second H1']],
            ['type' => 'image', 'data' => ['media_url' => '/img.jpg', 'alt' => '']],
            ['type' => 'cta', 'data' => ['button_url' => '#']],
            ['type' => 'text', 'data' => ['style' => ['bg_color' => '#ffffff', 'text_color' => '#eeeeee']]],
        ], '');

        $codes = array_column($issues, 'code');
        $this->assertContains('missing_meta_description', $codes);
        $this->assertContains('multiple_h1', $codes);
        $this->assertContains('missing_image_alt', $codes);
        $this->assertContains('placeholder_url', $codes);
        $this->assertContains('low_contrast', $codes);
    }

    public function test_server_side_block_locks_enforced_for_editors_and_bypassed_for_admins(): void
    {
        $editor = $this->makeUser(Role::Editor);
        $page = $this->makePage([
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    [
                        'id' => 'locked-1',
                        'type' => 'text',
                        'schema_version' => 1,
                        'locks' => ['move' => true, 'delete' => true, 'content_only' => true],
                        'data' => ['heading' => 'Locked', 'style' => ['bg_color' => '#ffffff']],
                    ],
                    [
                        'id' => 'free-2',
                        'type' => 'text',
                        'schema_version' => 1,
                        'data' => ['heading' => 'Free'],
                    ],
                ],
            ],
        ]);

        $this->actingAs($editor);
        $component = Livewire::test(VisualPageBuilder::class, ['record' => $page])
            ->call('deleteBlock', 0)
            ->call('moveBlock', 0, 1)
            ->call('pasteStyle', 0, ['bg_color' => '#000000']);

        // Editor could not delete, move, or re-style locked block
        $this->assertCount(2, $component->get('blocks'));
        $this->assertSame('locked-1', $component->get('blocks.0.id'));
        $this->assertSame('#ffffff', $component->get('blocks.0.data.style.bg_color'));

        // Admin can bypass locks and delete
        $admin = $this->makeUser(Role::Administrator);
        $this->actingAs($admin);
        $adminComponent = Livewire::test(VisualPageBuilder::class, ['record' => $page])
            ->call('deleteBlock', 0);

        $this->assertCount(1, $adminComponent->get('blocks'));
        $this->assertSame('free-2', $adminComponent->get('blocks.0.id'));
    }

    public function test_paste_block_assigns_fresh_uuid_and_renderer_sanitizes_anchor(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $this->actingAs($admin);

        $page = $this->makePage();

        $component = Livewire::test(VisualPageBuilder::class, ['record' => $page])
            ->call('pasteBlock', [
                'id' => 'old-uuid',
                'type' => 'text',
                'schema_version' => 1,
                'data' => ['heading' => 'Pasted', 'body' => 'Body'],
            ]);

        $pastedId = $component->get('blocks.0.id');
        $this->assertNotSame('old-uuid', $pastedId);
        $this->assertNotEmpty($pastedId);

        // Anchor sanitization + uniqueness in PageRenderer
        $html = app(PageRenderer::class)->render([
            'schema_version' => 1,
            'blocks' => [
                ['type' => 'text', 'anchor' => 'pricing-section', 'data' => ['body' => 'A']],
                ['type' => 'text', 'anchor' => 'pricing-section', 'data' => ['body' => 'B']],
                ['type' => 'text', 'anchor' => '123-invalid!', 'data' => ['body' => 'C']],
            ],
        ]);

        $this->assertSame(1, substr_count($html, 'id="pricing-section"'));
        $this->assertStringNotContainsString('id="123-invalid', $html);
    }

    public function test_brand_kit_and_block_action_registry_work(): void
    {
        $swatches = app(BrandKit::class)->swatches();
        $this->assertArrayHasKey('Primary', $swatches);
        $this->assertStringStartsWith('#', $swatches['Primary']);

        $registry = app(BlockActionRegistry::class);
        $registry->register('ai_rewrite', [
            'label' => 'AI Rewrite',
            'event' => 'aiRewrite',
            'appliesToTypes' => ['text'],
        ]);

        $textActions = $registry->forBlockType('text');
        $imageActions = $registry->forBlockType('image');
        $this->assertCount(1, $textActions);
        $this->assertSame('AI Rewrite', $textActions[0]['label']);
        $this->assertCount(0, $imageActions);
    }
}
