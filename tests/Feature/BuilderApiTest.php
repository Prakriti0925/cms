<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Content\Models\Page;
use App\Core\Enums\Role;
use App\Filament\Pages\LicensesManager;
use App\Licensing\LicenseManager;
use App\Licensing\Models\LicenseCache;
use App\Models\User;
use App\PageBuilder\PageEditLockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BuilderApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(Role $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function makePage(array $overrides = []): Page
    {
        return Page::query()->create(array_merge([
            'title' => 'Vue Builder Page',
            'slug' => 'vue-builder-'.uniqid(),
            'status' => Page::STATUS_DRAFT,
            'schema_version' => 1,
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    ['id' => 'b-1', 'type' => 'heading', 'schema_version' => 1, 'data' => ['heading' => 'Hello Vue', 'level' => 'h1']],
                ],
            ],
        ], $overrides));
    }

    public function test_builder_api_enforces_authentication_and_authorization(): void
    {
        $page = $this->makePage();

        // Unauthenticated redirects to Filament login
        $this->get(route('builder.api.show', $page))->assertRedirect();

        // Unauthorized author gets 403
        $otherAuthor = $this->makeUser(Role::Author);
        $this->actingAs($otherAuthor)
            ->getJson(route('builder.api.show', $page))
            ->assertForbidden();

        // Authorized editor gets bootstrap payload with widgets & permissions
        $editor = $this->makeUser(Role::Editor);
        $this->actingAs($editor)
            ->getJson(route('builder.api.show', $page))
            ->assertOk()
            ->assertJsonPath('page.title', 'Vue Builder Page')
            ->assertJsonPath('permissions.canLock', false)
            ->assertJsonPath('permissions.canManageCustomCode', false)
            ->assertJsonStructure(['widgets', 'patterns', 'brand_swatches', 'urls']);
    }

    public function test_render_draft_and_publish_sanitize_xss_and_enforce_custom_css_permission(): void
    {
        $editor = $this->makeUser(Role::Editor);
        $page = $this->makePage();

        $payload = [
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    [
                        'id' => 'b-1',
                        'type' => 'cta',
                        'schema_version' => 1,
                        'data' => [
                            'heading' => 'Act Now',
                            'description' => '<script>alert(1)</script><p>Safe text</p>',
                            'button_url' => 'javascript:alert(1)',
                            'custom_css' => 'color: red;',
                        ],
                    ],
                ],
            ],
        ];

        // Render endpoint returns sanitized HTML & CSS
        $renderRes = $this->actingAs($editor)
            ->postJson(route('builder.api.render', $page), $payload)
            ->assertOk()
            ->assertJsonStructure(['html', 'css', 'assets']);

        $this->assertStringNotContainsString('<script', (string) $renderRes->json('html'));
        $this->assertStringContainsString('Safe text', (string) $renderRes->json('html'));

        // Save draft strips custom_css for non-admin Editor and creates revision
        $this->actingAs($editor)
            ->postJson(route('builder.api.draft', $page), $payload)
            ->assertOk()
            ->assertJsonPath('status', 'saved');

        $fresh = $page->fresh();
        $savedDocument = $fresh->draftDocument();
        $this->assertSame('#', $savedDocument['blocks'][0]['data']['button_url']);
        $this->assertArrayNotHasKey('custom_css', $savedDocument['blocks'][0]['data']);

        // Publish check_only returns health issues without publishing
        $this->actingAs($editor)
            ->postJson(route('builder.api.publish', $page), [...$payload, 'check_only' => true])
            ->assertOk()
            ->assertJsonStructure(['issues']);
        $this->assertSame(Page::STATUS_DRAFT, $page->fresh()->status);

        // Full publish updates status & writes audit log
        $this->actingAs($editor)
            ->postJson(route('builder.api.publish', $page), $payload)
            ->assertOk()
            ->assertJsonPath('status', 'published');
        $this->assertSame(Page::STATUS_PUBLISHED, $page->fresh()->status);
    }

    public function test_render_returns_versioned_contract_and_canonical_fragments(): void
    {
        $editor = $this->makeUser(Role::Editor);
        $page = $this->makePage();

        $response = $this->actingAs($editor)
            ->postJson(route('builder.api.render', $page), [
                'document' => $page->document,
                'editor_mode' => true,
                'include_fragments' => true,
                'request_id' => 'render-request-1',
            ])
            ->assertOk()
            ->assertJsonPath('channel', 'cms-builder')
            ->assertJsonPath('protocolVersion', 1)
            ->assertJsonPath('type', 'render')
            ->assertJsonPath('requestId', 'render-request-1')
            ->assertJsonPath('documentRevision', (int) $page->draft_version)
            ->assertJsonPath('error', null)
            ->assertJsonStructure([
                'payload' => ['html', 'css', 'assets', 'schemaVersion', 'fragments'],
                'html',
                'css',
                'assets',
            ]);

        $fragments = $response->json('payload.fragments');
        $this->assertIsArray($fragments);
        $this->assertArrayHasKey('b-1', $fragments);
        $this->assertStringContainsString('Hello Vue', (string) $fragments['b-1']);
        $this->assertSame($response->json('payload.html'), $response->json('html'));
    }

    public function test_schema_validation_returns_a_versioned_error_for_render_and_draft(): void
    {
        $editor = $this->makeUser(Role::Editor);
        $page = $this->makePage();
        $invalidDocument = $page->document;
        $invalidDocument['blocks'][0]['data']['heading'] = ['not', 'a', 'string'];

        foreach (['builder.api.render', 'builder.api.draft'] as $routeName) {
            $this->actingAs($editor)
                ->postJson(route($routeName, $page), [
                    'document' => $invalidDocument,
                    'request_id' => 'invalid-request',
                ])
                ->assertStatus(422)
                ->assertJsonPath('type', 'error')
                ->assertJsonPath('protocolVersion', 1)
                ->assertJsonPath('requestId', 'invalid-request')
                ->assertJsonPath('error.code', 'invalid_document');
        }
    }

    public function test_fragment_endpoint_renders_only_the_requested_block(): void
    {
        $editor = $this->makeUser(Role::Editor);
        $page = $this->makePage();
        $document = $page->document;
        $document['blocks'][] = [
            'id' => 'b-2',
            'type' => 'text',
            'schema_version' => 1,
            'data' => ['body' => '<p>Second block</p>'],
        ];

        $response = $this->actingAs($editor)
            ->postJson(route('builder.api.render-fragment', $page), [
                'document' => $document,
                'block_id' => 'b-2',
                'request_id' => 'fragment-1',
            ])
            ->assertOk()
            ->assertJsonPath('type', 'fragment')
            ->assertJsonPath('payload.blockId', 'b-2')
            ->assertJsonPath('block_id', 'b-2');

        $html = (string) $response->json('payload.html');
        $this->assertStringContainsString('Second block', $html);
        $this->assertStringNotContainsString('Hello Vue', $html);
    }

    public function test_render_scopes_css_and_sanitizes_nested_repeater_urls(): void
    {
        $editor = $this->makeUser(Role::Editor);
        $page = $this->makePage([
            'document' => [
                'schema_version' => 1,
                'blocks' => [[
                    'id' => 'buttons-block',
                    'type' => 'buttons',
                    'schema_version' => 1,
                    'data' => [
                        'buttons' => [[
                            'label' => 'Bad link',
                            'url' => "javascript:alert('xss')",
                            'variant' => 'primary',
                        ]],
                        'style' => ['base' => ['normal' => ['padding' => '1rem']]],
                    ],
                ]],
            ],
        ]);

        $response = $this->actingAs($editor)
            ->postJson(route('builder.api.render', $page), [
                'document' => $page->document,
                'editor_mode' => false,
                'request_id' => 'css-request',
            ])
            ->assertOk();

        $html = (string) $response->json('html');
        $css = (string) $response->json('css');

        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringContainsString('data-block-uid="buttons-block"', $html);
        $this->assertStringContainsString('.cms-blk-buttons-block', $css);
        $this->assertStringContainsString('@layer cms-blocks', $css);
    }

    public function test_vue_draft_endpoint_sanitizes_nested_container_blocks(): void
    {
        $editor = $this->makeUser(Role::Editor);
        $page = $this->makePage();

        $document = [
            'schema_version' => 1,
            'blocks' => [[
                'id' => 'columns-1',
                'type' => 'columns',
                'schema_version' => 1,
                'data' => [
                    'layout' => '50_50',
                    'columns' => [[
                        'blocks' => [[
                            'id' => 'nested-text',
                            'type' => 'text',
                            'schema_version' => 1,
                            'data' => ['body' => '<p onclick="evil()">Hello</p><script>window.evil = true</script>'],
                        ], [
                            'id' => 'nested-buttons',
                            'type' => 'buttons',
                            'schema_version' => 1,
                            'data' => ['buttons' => [[
                                'label' => 'Bad link',
                                'url' => 'javascript:alert(1)',
                            ]]],
                        ]],
                    ]],
                ],
            ]],
        ];

        $this->actingAs($editor)
            ->postJson(route('builder.api.draft', $page), ['document' => $document])
            ->assertOk();

        $saved = $page->fresh()->draftDocument();
        $nestedText = $saved['blocks'][0]['data']['columns'][0]['blocks'][0]['data']['body'];
        $nestedUrl = $saved['blocks'][0]['data']['columns'][0]['blocks'][1]['data']['buttons'][0]['url'];

        $this->assertStringNotContainsString('<script', $nestedText);
        $this->assertStringNotContainsString('onclick', $nestedText);
        $this->assertSame('#', $nestedUrl);
    }

    public function test_editor_and_published_page_share_the_same_canonical_block_html(): void
    {
        $editor = $this->makeUser(Role::Editor);
        $page = $this->makePage([
            'status' => Page::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);

        $canonical = $this->actingAs($editor)
            ->postJson(route('builder.api.render', $page), [
                'document' => $page->document,
                'editor_mode' => false,
                'request_id' => 'roundtrip-1',
            ])
            ->assertOk();

        $html = (string) $canonical->json('payload.html');
        $this->assertStringContainsString('Hello Vue', $html);

        $this->get('/'.$page->slug)
            ->assertOk()
            ->assertSee($html, false);
    }

    public function test_show_returns_latest_draft_and_lock_ownership(): void
    {
        $editorA = $this->makeUser(Role::Editor);
        $editorB = $this->makeUser(Role::Editor);
        $page = $this->makePage([
            'draft' => [
                'title' => 'Draft title',
                'metadata' => ['slug' => $pageSlug = 'draft-'.uniqid(), 'meta_title' => 'Draft meta'],
                'document' => [
                    'schema_version' => 1,
                    'blocks' => [[
                        'id' => 'draft-block',
                        'type' => 'heading',
                        'schema_version' => 1,
                        'data' => ['heading' => 'Draft heading', 'level' => 'h2'],
                    ]],
                ],
            ],
            'draft_version' => 4,
        ]);

        $this->actingAs($editorA)
            ->getJson(route('builder.api.show', $page))
            ->assertOk()
            ->assertJsonPath('page.title', 'Draft title')
            ->assertJsonPath('page.slug', $pageSlug)
            ->assertJsonPath('document.blocks.0.id', 'draft-block')
            ->assertJsonPath('document_revision', 4)
            ->assertJsonPath('lock.acquired', true)
            ->assertJsonStructure(['lock' => ['token', 'expires_at', 'ttl_seconds']]);

        $this->assertNotEmpty(app(PageEditLockService::class)->current($page)?->token);

        $this->actingAs($editorB)
            ->getJson(route('builder.api.show', $page))
            ->assertOk()
            ->assertJsonPath('lock.acquired', false)
            ->assertJsonPath('lock.token', null)
            ->assertJsonPath('document.blocks.0.id', 'draft-block');
    }

    public function test_show_exposes_entitled_products_for_pro_widget_gating(): void
    {
        $editor = $this->makeUser(Role::Editor);
        $page = $this->makePage();

        LicenseCache::query()->create([
            'product_slug' => 'pro-blocks-pack',
            'license_key_fingerprint' => hash('sha256', 'KEY-PRO-TEST-1001'),
            'ownership_status' => 'owned',
            'update_entitlement_status' => 'active',
            'activation_status' => 'active',
            'verified_at' => now(),
            'grace_until' => now()->addDays(21),
        ]);

        $this->actingAs($editor)
            ->getJson(route('builder.api.show', $page))
            ->assertOk()
            ->assertJsonPath('entitlements', ['pro-blocks-pack'])
            ->assertJsonPath('urls.licenses', LicensesManager::getUrl())
            ->assertJsonPath('urls.marketplace', app(LicenseManager::class)->baseUrl())
            ->assertJsonFragment(['requires_product' => 'pro-blocks-pack']);
    }

    public function test_template_library_returns_real_insertable_pro_templates(): void
    {
        $editor = $this->makeUser(Role::Editor);
        $page = $this->makePage();

        LicenseCache::query()->create([
            'product_slug' => 'pro-blocks-pack',
            'license_key_fingerprint' => hash('sha256', 'KEY-PRO-TEMPLATES-1001'),
            'ownership_status' => 'owned',
            'update_entitlement_status' => 'active',
            'activation_status' => 'active',
            'verified_at' => now(),
            'grace_until' => now()->addDays(21),
        ]);

        $response = $this->actingAs($editor)
            ->getJson(route('builder.api.show', $page))
            ->assertOk();

        $templates = $response->json('templates');

        $this->assertCount(18, $templates);
        $this->assertCount(18, collect($templates)->pluck('slug')->unique());
        $this->assertTrue(collect($templates)->every(fn (array $template): bool => $template['licensed'] === true));
        $this->assertTrue(collect($templates)->every(fn (array $template): bool => count($template['blocks']) > 0));
        $this->assertTrue(collect($templates)->every(fn (array $template): bool => $template['requires_product'] === 'pro-blocks-pack'));
    }

    public function test_draft_save_preserves_published_document_and_rejects_stale_revision(): void
    {
        $editor = $this->makeUser(Role::Editor);
        $page = $this->makePage([
            'status' => Page::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
        $liveBefore = $page->document;

        $draftDocument = [
            'schema_version' => 1,
            'blocks' => [[
                'id' => 'b-1',
                'type' => 'heading',
                'schema_version' => 1,
                'data' => ['heading' => 'New draft heading', 'level' => 'h1'],
            ]],
        ];

        $this->actingAs($editor)
            ->postJson(route('builder.api.draft', $page), [
                'document' => $draftDocument,
                'document_revision' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('document_revision', 1);

        $fresh = $page->fresh();
        $this->assertSame($liveBefore, $fresh->document);
        $this->assertSame('New draft heading', $fresh->draftDocument()['blocks'][0]['data']['heading']);
        $this->assertSame(1, $fresh->draft_version);

        $this->actingAs($editor)
            ->postJson(route('builder.api.draft', $page), [
                'document' => [
                    'schema_version' => 1,
                    'blocks' => [[
                        'id' => 'b-1',
                        'type' => 'heading',
                        'schema_version' => 1,
                        'data' => ['heading' => 'Stale tab heading', 'level' => 'h1'],
                    ]],
                ],
                'document_revision' => 0,
            ])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'conflict')
            ->assertJsonPath('documentRevision', 1);

        $fresh = $page->fresh();
        $this->assertSame('New draft heading', $fresh->draftDocument()['blocks'][0]['data']['heading']);
        $this->assertSame(1, $fresh->draft_version);
        $this->assertSame($liveBefore, $fresh->document);
    }

    public function test_draft_save_requires_the_current_lock_token(): void
    {
        $owner = $this->makeUser(Role::Editor);
        $otherEditor = $this->makeUser(Role::Editor);
        $page = $this->makePage();
        $lock = app(PageEditLockService::class)->acquire($page, $owner)['lock'];
        $this->assertNotNull($lock);

        $payload = ['document' => $page->draftDocument()];

        $this->actingAs($otherEditor)
            ->postJson(route('builder.api.draft', $page), $payload)
            ->assertStatus(423)
            ->assertJsonPath('error.code', 'locked');

        $this->actingAs($owner)
            ->postJson(route('builder.api.draft', $page), [...$payload, 'lock_token' => 'not-the-token'])
            ->assertStatus(423)
            ->assertJsonPath('error.code', 'locked');

        $this->actingAs($owner)
            ->postJson(route('builder.api.draft', $page), [...$payload, 'lock_token' => $lock->token])
            ->assertOk()
            ->assertJsonPath('status', 'saved');

        $this->assertSame(1, $page->fresh()->draft_version);
    }

    public function test_lock_heartbeat_and_release_hand_over_edit_rights(): void
    {
        $owner = $this->makeUser(Role::Editor);
        $otherEditor = $this->makeUser(Role::Editor);
        $page = $this->makePage();
        $lock = app(PageEditLockService::class)->acquire($page, $owner)['lock'];
        $this->assertNotNull($lock);

        $this->actingAs($otherEditor)
            ->postJson(route('builder.api.lock-heartbeat', $page), ['lock_token' => null])
            ->assertStatus(423)
            ->assertJsonPath('acquired', false);

        $this->actingAs($owner)
            ->postJson(route('builder.api.lock-heartbeat', $page), ['lock_token' => $lock->token])
            ->assertOk()
            ->assertJsonPath('acquired', true)
            ->assertJsonPath('token', $lock->token);

        $this->actingAs($owner)
            ->postJson(route('builder.api.lock-release', $page), ['lock_token' => $lock->token])
            ->assertOk()
            ->assertJsonPath('released', true);

        $this->actingAs($otherEditor)
            ->postJson(route('builder.api.lock-heartbeat', $page), ['lock_token' => null])
            ->assertOk()
            ->assertJsonPath('acquired', true);
    }

    public function test_publish_is_blocked_by_a_stale_revision(): void
    {
        $editor = $this->makeUser(Role::Editor);
        $page = $this->makePage();

        $this->actingAs($editor)
            ->postJson(route('builder.api.publish', $page), [
                'document' => $page->draftDocument(),
                'document_revision' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'published');

        $publishedDocument = $page->fresh()->document;

        $this->actingAs($editor)
            ->postJson(route('builder.api.publish', $page), [
                'document' => [
                    'schema_version' => 1,
                    'blocks' => [[
                        'id' => 'b-1',
                        'type' => 'heading',
                        'schema_version' => 1,
                        'data' => ['heading' => 'Stale publish', 'level' => 'h1'],
                    ]],
                ],
                'document_revision' => 0,
            ])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'conflict');

        $this->assertSame($publishedDocument, $page->fresh()->document);
    }

    public function test_media_upload_endpoint_creates_media_record(): void
    {
        Storage::fake('public');
        $admin = $this->makeUser(Role::Administrator);

        $this->actingAs($admin)
            ->postJson(route('builder.api.media'), [
                'file' => UploadedFile::fake()->image('banner.png', 640, 480),
            ])
            ->assertCreated()
            ->assertJsonPath('filename', 'banner.png');

        $this->assertDatabaseHas('media', ['filename' => 'banner.png']);
    }

    public function test_blank_page_render_returns_the_protocol_envelope(): void
    {
        $admin = $this->makeUser(Role::Administrator);

        $this->actingAs($admin)
            ->postJson(route('builder.api.blank.render'), [
                'document' => ['schema_version' => 1, 'blocks' => []],
                'request_id' => 'blank-1',
            ])
            ->assertOk()
            ->assertJsonPath('protocolVersion', 1)
            ->assertJsonPath('type', 'render')
            ->assertJsonPath('requestId', 'blank-1')
            ->assertJsonPath('payload.schemaVersion', 1)
            ->assertJsonStructure([
                'payload' => ['html', 'css', 'assets', 'schemaVersion'],
                'html',
                'css',
                'assets',
            ]);
    }
}
