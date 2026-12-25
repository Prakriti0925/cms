<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Content\Models\Media;
use App\Content\Models\Page;
use App\Core\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuilderStudioRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_studio_route_requires_authentication_and_renders_bootstrap_for_admin(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $page = Page::query()->create([
            'author_id' => $admin->id,
            'title' => 'Studio Test Page',
            'slug' => 'studio-test-page',
            'status' => Page::STATUS_DRAFT,
            'document' => ['schema_version' => 1, 'blocks' => []],
            'schema_version' => 1,
        ]);

        // Guest should be redirected to login
        $this->get(route('builder.studio', ['page' => $page->id]))
            ->assertRedirect();

        // Admin gets 200 with inline Vue bootstrap and render_fragment URL
        $response = $this->actingAs($admin)
            ->get(route('builder.studio', ['page' => $page->id]));

        $response->assertOk();
        $response->assertSee('id="cms-vue-builder-bootstrap"', false);
        $response->assertSee('id="cms-vue-builder-root"', false);
        $response->assertSee('render_fragment', false);
    }

    public function test_media_library_api_lists_and_filters_media_for_authorized_user(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);

        Media::create([
            'disk' => 'public',
            'path' => 'media/hero-banner.jpg',
            'filename' => 'hero-banner.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 12345,
            'alt' => 'Hero Banner',
        ]);
        Media::create([
            'disk' => 'public',
            'path' => 'media/team-photo.png',
            'filename' => 'team-photo.png',
            'mime_type' => 'image/png',
            'size' => 54321,
            'alt' => 'Team Photo',
        ]);

        // Guest denied
        $this->getJson(route('builder.api.media.index'))->assertStatus(401);

        // Admin gets filtered results
        $response = $this->actingAs($admin)
            ->getJson(route('builder.api.media.index', ['q' => 'hero']));

        $response->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.filename', 'hero-banner.jpg');
    }

    public function test_render_fragment_renders_nested_grid_children_and_compiles_nested_css(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $page = Page::query()->create([
            'author_id' => $admin->id,
            'title' => 'Test Page',
            'slug' => 'test-page-'.uniqid(),
            'status' => Page::STATUS_DRAFT,
            'document' => ['schema_version' => 1, 'blocks' => []],
            'schema_version' => 1,
        ]);

        $document = [
            'schema_version' => 1,
            'blocks' => [
                [
                    'id' => 'grid-root-1',
                    'type' => 'grid',
                    'schema_version' => 1,
                    'data' => [
                        'columns' => 'repeat(2, minmax(0, 1fr))',
                        'gap' => '1.5rem',
                        'blocks' => [
                            [
                                'id' => 'slot-child-1',
                                'type' => 'div_block',
                                'schema_version' => 1,
                                'data' => [
                                    'tag' => 'div',
                                    'blocks' => [
                                        [
                                            'id' => 'heading-nested-1',
                                            'type' => 'heading',
                                            'schema_version' => 1,
                                            'data' => [
                                                'heading' => 'Nested Grid Title <script>alert(1)</script>',
                                                'level' => 'h2',
                                                'style' => [
                                                    'base' => [
                                                        'normal' => [
                                                            'color' => '#1e293b',
                                                            'width' => '100%',
                                                        ],
                                                    ],
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                                'style' => [
                                    'base' => [
                                        'normal' => ['width' => '48%'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->actingAs($admin)
            ->postJson(route('builder.api.render-fragment', ['page' => $page->id]), [
                'document' => $document,
                'editor_mode' => true,
                'block_id' => 'grid-root-1',
                'request_id' => '42',
            ]);

        $response->assertOk()
            ->assertJsonPath('type', 'fragment')
            ->assertJsonPath('requestId', '42')
            ->assertJsonPath('payload.blockId', 'grid-root-1');

        $html = (string) $response->json('payload.html');
        $css = (string) $response->json('payload.css');

        $this->assertStringContainsString('Nested Grid Title', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('.cms-blk-slot-child-1', $css);
        $this->assertStringContainsString('.cms-blk-heading-nested-1', $css);
    }

    public function test_render_fragment_returns_404_for_missing_block_id(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $page = Page::query()->create([
            'author_id' => $admin->id,
            'title' => 'Test Page',
            'slug' => 'test-page-'.uniqid(),
            'status' => Page::STATUS_DRAFT,
            'document' => ['schema_version' => 1, 'blocks' => []],
            'schema_version' => 1,
        ]);

        $this->actingAs($admin)
            ->postJson(route('builder.api.render-fragment', ['page' => $page->id]), [
                'document' => ['schema_version' => 1, 'blocks' => []],
                'editor_mode' => true,
                'block_id' => 'does-not-exist',
                'request_id' => '99',
            ])
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'block_not_found');
    }

    public function test_recursive_sanitization_enforces_custom_css_and_locks_on_nested_blocks(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $editor = User::factory()->create(['role' => Role::Editor]);

        $initialDoc = [
            'schema_version' => 1,
            'blocks' => [
                [
                    'id' => 'grid-1',
                    'type' => 'grid',
                    'schema_version' => 1,
                    'data' => [
                        'columns' => 'repeat(2, minmax(0, 1fr))',
                        'blocks' => [
                            [
                                'id' => 'div-nested',
                                'type' => 'div_block',
                                'schema_version' => 1,
                                'locks' => ['delete' => true],
                                'data' => [
                                    'tag' => 'div',
                                    'blocks' => [
                                        [
                                            'id' => 'heading-deep',
                                            'type' => 'heading',
                                            'schema_version' => 1,
                                            'data' => ['heading' => 'Original', 'level' => 'h2'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $page = Page::query()->create([
            'author_id' => $admin->id,
            'title' => 'Nested Security Page',
            'slug' => 'nested-security-'.uniqid(),
            'status' => Page::STATUS_DRAFT,
            'document' => $initialDoc,
            'schema_version' => 1,
        ]);

        // Editor attempts to inject nested custom_css and strip nested lock on div-nested
        $tampered = $initialDoc;
        unset($tampered['blocks'][0]['data']['blocks'][0]['locks']);
        $tampered['blocks'][0]['data']['blocks'][0]['data']['custom_css'] = '.hack { color: red; }';
        $tampered['blocks'][0]['data']['blocks'][0]['data']['blocks'][0]['data']['custom_css'] = '.deep { color: blue; }';

        $res = $this->actingAs($editor)
            ->postJson(route('builder.api.draft', ['page' => $page->id]), [
                'title' => $page->title,
                'slug' => $page->slug,
                'document' => $tampered,
            ]);

        $res->assertOk();
        $page->refresh();
        $savedNestedDiv = $page->draftDocument()['blocks'][0]['data']['blocks'][0];
        $savedDeepHeading = $savedNestedDiv['data']['blocks'][0];

        $this->assertArrayNotHasKey('custom_css', $savedNestedDiv['data']);
        $this->assertArrayNotHasKey('custom_css', $savedDeepHeading['data']);
        $this->assertSame(['delete' => true], $savedNestedDiv['locks'] ?? null);
    }

    public function test_render_fragment_preserves_original_top_level_block_index(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $page = Page::query()->create([
            'author_id' => $admin->id,
            'title' => 'Index Preservation Page',
            'slug' => 'index-preservation-'.uniqid(),
            'status' => Page::STATUS_DRAFT,
            'document' => ['schema_version' => 1, 'blocks' => []],
            'schema_version' => 1,
        ]);

        $doc = [
            'schema_version' => 1,
            'blocks' => [
                ['id' => 'blk-zero', 'type' => 'heading', 'schema_version' => 1, 'data' => ['heading' => 'Zero', 'level' => 'h2']],
                ['id' => 'blk-one', 'type' => 'heading', 'schema_version' => 1, 'data' => ['heading' => 'One', 'level' => 'h2']],
                ['id' => 'blk-two', 'type' => 'heading', 'schema_version' => 1, 'data' => ['heading' => 'Two', 'level' => 'h2']],
            ],
        ];

        foreach (['blk-zero' => 0, 'blk-one' => 1, 'blk-two' => 2] as $blkId => $expectedIndex) {
            $res = $this->actingAs($admin)
                ->postJson(route('builder.api.render-fragment', ['page' => $page->id]), [
                    'document' => $doc,
                    'editor_mode' => true,
                    'block_id' => $blkId,
                    'request_id' => (string) ($expectedIndex + 1),
                ]);

            $res->assertOk();
            $html = (string) $res->json('payload.html');
            $this->assertStringContainsString('data-cms-block-id="'.$blkId.'"', $html);
            $this->assertStringContainsString('data-cms-block-index="'.$expectedIndex.'"', $html);
        }
    }
}
