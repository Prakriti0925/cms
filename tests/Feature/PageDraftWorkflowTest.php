<?php

namespace Tests\Feature;

use App\Content\Models\Page;
use App\Core\Enums\Role;
use App\Filament\Pages\VisualPageBuilder;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\User;
use App\PageBuilder\BlockRegistry;
use App\PageBuilder\DocumentSchema;
use App\PageBuilder\PageDraftService;
use App\PageBuilder\PageEditLockService;
use App\PageBuilder\RevisionDiff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class PageDraftWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(Role $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function makePage(array $overrides = []): Page
    {
        return Page::query()->create(array_merge([
            'title' => 'Live Page Title',
            'slug' => 'draft-workflow-'.uniqid(),
            'status' => Page::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
            'schema_version' => 1,
            'meta_title' => 'Live Meta Title',
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    [
                        'id' => 'blk-heading-1',
                        'type' => 'heading',
                        'schema_version' => 1,
                        'data' => ['heading' => 'Live Heading', 'level' => 'h1'],
                    ],
                ],
            ],
        ], $overrides));
    }

    private function headingDocument(string $heading): array
    {
        return [
            'schema_version' => 1,
            'blocks' => [
                [
                    'id' => 'blk-heading-1',
                    'type' => 'heading',
                    'schema_version' => 1,
                    'data' => ['heading' => $heading, 'level' => 'h1'],
                ],
            ],
        ];
    }

    public function test_draft_saves_stay_isolated_from_live_content_until_published(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $page = $this->makePage();
        $service = app(PageDraftService::class);

        $saved = $service->save(
            $page,
            [
                'title' => 'Draft Page Title',
                'metadata' => ['meta_title' => 'Draft Meta Title'],
                'document' => $this->headingDocument('Draft Heading'),
            ],
            $admin,
            (int) $page->draft_version,
            null,
            true,
            'Workflow test draft',
            Page::STATUS_PUBLISHED,
        );

        $this->assertTrue($saved['ok']);
        $this->assertSame('saved', $saved['reason']);

        $fresh = $page->fresh();
        $this->assertSame('Live Page Title', $fresh->title);
        $this->assertSame('Live Meta Title', $fresh->meta_title);
        $this->assertSame('Live Heading', $fresh->document['blocks'][0]['data']['heading']);
        $this->assertSame('Draft Heading', $fresh->draftDocument()['blocks'][0]['data']['heading']);
        $this->assertSame('Draft Page Title', $fresh->draftTitle());
        $this->assertSame(1, $fresh->draft_version);
        $this->assertTrue($fresh->hasDraft());
        $this->assertDatabaseHas('page_revisions', [
            'page_id' => $page->getKey(),
            'is_autosave' => true,
            'is_published' => false,
            'title' => 'Draft Page Title',
        ]);

        $published = $service->publish(
            $fresh,
            $fresh->draftPayload(),
            $admin,
            (int) $fresh->draft_version,
            null,
            'Workflow test publish',
        );

        $this->assertTrue($published['ok']);
        $this->assertSame('published', $published['reason']);
        $this->assertTrue($published['revision']?->is_published);

        $live = $page->fresh();
        $this->assertSame('Draft Page Title', $live->title);
        $this->assertSame('Draft Meta Title', $live->meta_title);
        $this->assertSame('Draft Heading', $live->document['blocks'][0]['data']['heading']);
        $this->assertSame(Page::STATUS_PUBLISHED, $live->status);
        $this->assertNull($live->draft);
        $this->assertFalse($live->hasDraft());
        $this->assertSame(2, $live->draft_version);
    }

    public function test_signed_draft_preview_renders_the_draft_while_public_page_stays_live(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $page = $this->makePage();

        app(PageDraftService::class)->save(
            $page,
            ['document' => $this->headingDocument('Draft Preview Heading')],
            $admin,
            (int) $page->draft_version,
        );

        $this->get('/'.$page->slug)
            ->assertOk()
            ->assertSee('Live Heading')
            ->assertDontSee('Draft Preview Heading');

        $this->get(URL::signedRoute('pages.draft-preview', ['page' => $page]))
            ->assertOk()
            ->assertSee('Draft Preview Heading')
            ->assertSee('Draft Preview — Not Live');
    }

    public function test_edit_locks_block_other_editors_and_expire_cleanly(): void
    {
        $first = $this->makeUser(Role::Editor);
        $second = $this->makeUser(Role::Editor);
        $page = $this->makePage();
        $locks = app(PageEditLockService::class);
        $drafts = app(PageDraftService::class);

        $acquired = $locks->acquire($page, $first);
        $this->assertTrue($acquired['acquired']);
        $token = $acquired['lock']->token;

        $contended = $locks->acquire($page, $second);
        $this->assertFalse($contended['acquired']);

        $blocked = $drafts->save(
            $page,
            ['document' => $this->headingDocument('Blocked Heading')],
            $second,
            (int) $page->draft_version,
        );
        $this->assertFalse($blocked['ok']);
        $this->assertSame('locked', $blocked['reason']);
        $this->assertFalse($page->fresh()->hasDraft());

        $saved = $drafts->save(
            $page,
            ['document' => $this->headingDocument('Owner Heading')],
            $first,
            (int) $page->draft_version,
            $token,
        );
        $this->assertTrue($saved['ok']);

        $acquired['lock']->forceFill(['expires_at' => now()->subMinute()])->save();

        $takenOver = $locks->acquire($page, $second);
        $this->assertTrue($takenOver['acquired']);

        $stale = $drafts->save(
            $page,
            ['document' => $this->headingDocument('Stale Owner Heading')],
            $first,
            (int) $page->fresh()->draft_version,
            $token,
        );
        $this->assertFalse($stale['ok']);
        $this->assertSame('locked', $stale['reason']);
        $this->assertSame('Owner Heading', $page->fresh()->draftDocument()['blocks'][0]['data']['heading']);
    }

    public function test_stale_draft_versions_fail_with_conflict_without_overwriting(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $page = $this->makePage();
        $locks = app(PageEditLockService::class);
        $drafts = app(PageDraftService::class);

        $lock = $locks->acquire($page, $admin)['lock'];

        $first = $drafts->save(
            $page,
            ['document' => $this->headingDocument('First Save')],
            $admin,
            (int) $page->draft_version,
            $lock->token,
        );
        $this->assertTrue($first['ok']);

        $conflict = $drafts->save(
            $page,
            ['document' => $this->headingDocument('Stale Save')],
            $admin,
            (int) $page->draft_version,
            $lock->token,
        );
        $this->assertFalse($conflict['ok']);
        $this->assertSame('conflict', $conflict['reason']);

        $fresh = $page->fresh();
        $this->assertSame(1, $fresh->draft_version);
        $this->assertSame('First Save', $fresh->draftDocument()['blocks'][0]['data']['heading']);
    }

    public function test_invalid_inspector_values_reject_the_whole_draft_and_keep_previous_content(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $page = $this->makePage();
        $service = app(PageDraftService::class);

        $result = $service->save(
            $page,
            [
                'document' => [
                    'schema_version' => 1,
                    'blocks' => [[
                        'id' => 'blk-heading-1',
                        'type' => 'heading',
                        'schema_version' => 1,
                        'data' => ['heading' => 'Invalid level', 'level' => 'h9'],
                    ]],
                ],
            ],
            $admin,
            (int) $page->draft_version,
        );

        $this->assertFalse($result['ok']);
        $this->assertSame('invalid', $result['reason']);
        $this->assertStringContainsString('blocks[0].data.level', $result['message']);

        $fresh = $page->fresh();
        $this->assertFalse($fresh->hasDraft());
        $this->assertSame('Live Heading', $fresh->document['blocks'][0]['data']['heading']);
        $this->assertDatabaseMissing('page_revisions', ['page_id' => $page->getKey()]);
    }

    public function test_unknown_block_types_are_preserved_for_missing_block_fallback(): void
    {
        $validated = app(DocumentSchema::class)->validate([
            'schema_version' => 1,
            'blocks' => [[
                'type' => 'future_widget',
                'schema_version' => 1,
                'data' => ['anything' => 'preserved'],
            ]],
        ]);

        $this->assertSame('future_widget', $validated['blocks'][0]['type']);
        $this->assertSame('preserved', $validated['blocks'][0]['data']['anything']);
    }

    public function test_every_registered_block_default_data_satisfies_schema_validation(): void
    {
        $schema = app(DocumentSchema::class);
        $registry = app(BlockRegistry::class);

        foreach ($registry->all() as $definition) {
            $validated = $schema->validate([
                'schema_version' => 1,
                'blocks' => [[
                    'type' => $definition->type(),
                    'schema_version' => 1,
                    'data' => $definition->defaultData(),
                ]],
            ]);

            $this->assertSame($definition->type(), $validated['blocks'][0]['type']);
        }
    }

    public function test_revision_diff_reports_title_metadata_and_block_changes(): void
    {
        $document = static fn (array $blocks): array => [
            'schema_version' => 1,
            'blocks' => $blocks,
        ];

        $from = [
            'title' => 'Old Title',
            'metadata' => ['slug' => 'same-slug', 'meta_title' => 'Old Meta'],
            'document' => $document([
                ['id' => 'u', 'type' => 'text', 'schema_version' => 1, 'data' => ['body' => '<p>Same</p>']],
                ['id' => 'a', 'type' => 'heading', 'schema_version' => 1, 'data' => ['heading' => 'Old Heading', 'level' => 'h1']],
                ['id' => 'b', 'type' => 'text', 'schema_version' => 1, 'data' => ['body' => '<p>Bee</p>']],
                ['id' => 'c', 'type' => 'text', 'schema_version' => 1, 'data' => ['body' => '<p>See</p>']],
                ['id' => 'd', 'type' => 'text', 'schema_version' => 1, 'data' => ['body' => '<p>Dee</p>']],
            ]),
        ];

        $to = [
            'title' => 'New Title',
            'metadata' => ['slug' => 'same-slug', 'meta_title' => 'New Meta'],
            'document' => $document([
                ['id' => 'u', 'type' => 'text', 'schema_version' => 1, 'data' => ['body' => '<p>Same</p>']],
                ['id' => 'a', 'type' => 'heading', 'schema_version' => 1, 'data' => ['heading' => 'New Heading', 'level' => 'h2']],
                ['id' => 'c', 'type' => 'text', 'schema_version' => 1, 'data' => ['body' => '<p>See</p>']],
                ['id' => 'b', 'type' => 'text', 'schema_version' => 1, 'data' => ['body' => '<p>Bee</p>']],
                ['id' => 'e', 'type' => 'text', 'schema_version' => 1, 'data' => ['body' => '<p>Eee</p>']],
            ]),
        ];

        $diff = app(RevisionDiff::class)->compare($from, $to);

        $this->assertTrue($diff['title']['changed']);
        $this->assertSame('Old Title', $diff['title']['from']);
        $this->assertSame('New Title', $diff['title']['to']);
        $this->assertSame([], array_values(array_filter(
            $diff['metadata'],
            static fn (array $change): bool => $change['key'] === 'slug',
        )));
        $this->assertSame(1, $diff['summary']['metadata_changed']);
        $this->assertSame(1, $diff['summary']['title_changed']);
        $this->assertSame(1, $diff['summary']['unchanged']);
        $this->assertSame(1, $diff['summary']['changed']);
        $this->assertSame(2, $diff['summary']['moved']);
        $this->assertSame(1, $diff['summary']['added']);
        $this->assertSame(1, $diff['summary']['removed']);

        $changed = collect($diff['blocks'])->firstWhere('status', 'changed');
        $this->assertNotNull($changed);
        $this->assertSame('id:a', $changed['key']);
        $this->assertContains('Heading Text', array_column($changed['fields'], 'label'));
        $this->assertContains(
            ['key' => 'level', 'label' => 'Level', 'from' => 'h1', 'to' => 'h2'],
            $changed['fields'],
        );
    }

    public function test_admin_edit_form_loads_and_saves_the_working_draft_without_touching_live_content(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $page = $this->makePage();

        app(PageDraftService::class)->save(
            $page,
            [
                'title' => 'Draft Form Title',
                'metadata' => ['meta_title' => 'Draft Form Meta'],
                'document' => $this->headingDocument('Draft Form Heading'),
            ],
            $admin,
            (int) $page->draft_version,
        );

        $this->actingAs($admin);

        $component = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);

        $component->assertSet('data.title', 'Draft Form Title');

        $blocks = $component->get('data.document.blocks');
        $this->assertSame('Draft Form Heading', collect($blocks)->first()['data']['heading']);

        $component
            ->set('data.title', 'Draft Form Title Updated')
            ->call('save', false, false)
            ->assertHasNoFormErrors();

        $fresh = $page->fresh();
        $this->assertSame('Live Page Title', $fresh->title);
        $this->assertSame('Live Heading', $fresh->document['blocks'][0]['data']['heading']);
        $this->assertSame('Draft Form Title Updated', $fresh->draftTitle());
        $this->assertSame('Draft Form Heading', $fresh->draftDocument()['blocks'][0]['data']['heading']);
        $this->assertSame(2, $fresh->draft_version);
        $this->assertDatabaseHas('page_revisions', [
            'page_id' => $page->getKey(),
            'title' => 'Draft Form Title Updated',
            'is_published' => false,
        ]);
    }

    public function test_nested_blocks_are_sanitized_before_being_saved_to_the_draft(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $page = $this->makePage();

        $nested = [
            [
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
                            'data' => [
                                'body' => '<p onclick="evil()">Hello</p><script>window.evil = true</script>',
                            ],
                        ], [
                            'id' => 'nested-buttons',
                            'type' => 'buttons',
                            'schema_version' => 1,
                            'data' => [
                                'buttons' => [[
                                    'label' => 'Bad link',
                                    'url' => 'javascript:alert(1)',
                                ]],
                            ],
                        ]],
                    ]],
                ],
            ],
            [
                'id' => 'flex-1',
                'type' => 'flexbox',
                'schema_version' => 1,
                'data' => [
                    'blocks' => [[
                        'id' => 'direct-nested-text',
                        'type' => 'text',
                        'schema_version' => 1,
                        'data' => ['body' => '<p>Safe</p><a href="javascript:alert(2)">Link</a>'],
                    ]],
                ],
            ],
        ];

        $this->actingAs($admin);

        Livewire::test(VisualPageBuilder::class, ['record' => $page])
            ->set('blocks', $nested)
            ->call('saveDraft', true);

        $document = $page->fresh()->draftDocument();
        $nestedText = $document['blocks'][0]['data']['columns'][0]['blocks'][0]['data']['body'];
        $nestedButtons = $document['blocks'][0]['data']['columns'][0]['blocks'][1]['data']['buttons'];
        $directText = $document['blocks'][1]['data']['blocks'][0]['data']['body'];

        $this->assertStringNotContainsString('<script', $nestedText);
        $this->assertStringNotContainsString('onclick', $nestedText);
        $this->assertStringContainsString('Hello', $nestedText);
        $this->assertSame('#', $nestedButtons[0]['url']);
        $this->assertStringNotContainsString('javascript:', $directText);
        $this->assertStringContainsString('Safe', $directText);
        $this->assertStringContainsString('Link', $directText);
    }
}
