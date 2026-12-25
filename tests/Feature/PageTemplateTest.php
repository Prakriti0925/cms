<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Content\Models\Page;
use App\Core\Enums\Role;
use App\Filament\Pages\VisualPageBuilder;
use App\Models\User;
use App\PageBuilder\BuilderPortabilityService;
use App\PageBuilder\Models\GlobalClass;
use App\PageBuilder\Models\PageTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PageTemplateTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(Role $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function makePage(): Page
    {
        return Page::query()->create([
            'title' => 'Template Test Page',
            'slug' => 'template-test-'.uniqid(),
            'status' => Page::STATUS_DRAFT,
            'schema_version' => 1,
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    [
                        'id' => 'heading-template-test',
                        'type' => 'heading',
                        'schema_version' => 1,
                        'data' => ['heading' => 'Start here', 'level' => 'h1'],
                    ],
                ],
            ],
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sectionBlocks(): array
    {
        return [
            [
                'id' => 'original-columns',
                'type' => 'columns',
                'schema_version' => 1,
                'global_classes' => ['brand-card'],
                'preset_id' => 42,
                'sync_mode' => 'linked',
                'data' => [
                    'layout' => '50_50',
                    'columns' => [
                        [
                            'blocks' => [
                                [
                                    'id' => 'original-child',
                                    'type' => 'heading',
                                    'schema_version' => 1,
                                    'data' => ['heading' => 'Template Heading', 'level' => 'h2'],
                                ],
                            ],
                        ],
                        [
                            'blocks' => [
                                [
                                    'id' => 'original-text',
                                    'type' => 'text',
                                    'schema_version' => 1,
                                    'data' => ['body' => '<p>Template copy</p>'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function test_template_export_round_trips_blocks_global_classes_and_nested_ids(): void
    {
        GlobalClass::query()->create([
            'name' => 'Brand Card',
            'slug' => 'brand-card',
            'styles' => ['base' => ['normal' => ['padding' => '1rem']]],
        ]);

        $service = app(BuilderPortabilityService::class);
        $exported = $service->exportTemplate(
            $this->sectionBlocks(),
            'Marketing Section',
            'Reusable two-column section',
            PageTemplate::CATEGORY_SECTION,
        );

        $decoded = json_decode($exported, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('cms-template-v1', $decoded['format']);
        $this->assertSame('Marketing Section', $decoded['template']['name']);
        $this->assertSame('brand-card', $decoded['global_classes'][0]['slug']);

        $imported = $service->importTemplate($exported);

        $this->assertSame('Marketing Section', $imported['name']);
        $this->assertSame(PageTemplate::CATEGORY_SECTION, $imported['category']);
        $this->assertCount(1, $imported['blocks']);
        $this->assertNotSame('original-columns', $imported['blocks'][0]['id']);
        $this->assertArrayNotHasKey('preset_id', $imported['blocks'][0]);
        $this->assertArrayNotHasKey('sync_mode', $imported['blocks'][0]);
        $this->assertNotSame(
            'original-child',
            $imported['blocks'][0]['data']['columns'][0]['blocks'][0]['id'],
        );
        $this->assertSame(
            'Template Heading',
            $imported['blocks'][0]['data']['columns'][0]['blocks'][0]['data']['heading'],
        );
        $this->assertSame(['brand-card'], $imported['blocks'][0]['global_classes']);
    }

    public function test_template_import_sanitizes_content_and_preserves_unknown_blocks(): void
    {
        $payload = json_encode([
            'format' => 'cms-template-v1',
            'template' => [
                'name' => 'Imported <b>Template</b>',
                'description' => '<script>alert(1)</script>Useful section',
                'category' => 'not-a-category',
            ],
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    [
                        'id' => 'legacy-block',
                        'type' => 'legacy_custom_block',
                        'schema_version' => 7,
                        'data' => ['anything' => 'preserved'],
                    ],
                    [
                        'id' => 'unsafe-cta',
                        'type' => 'cta',
                        'schema_version' => 1,
                        'data' => [
                            'heading' => 'Contact us',
                            'description' => '<script>alert(1)</script><p>Safe copy</p>',
                            'button_url' => 'javascript:alert(1)',
                        ],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $imported = app(BuilderPortabilityService::class)->importTemplate($payload);

        $this->assertSame('Imported Template', $imported['name']);
        $this->assertSame('Useful section', $imported['description']);
        $this->assertSame(PageTemplate::CATEGORY_SECTION, $imported['category']);
        $this->assertCount(2, $imported['blocks']);
        $this->assertSame('legacy_custom_block', $imported['blocks'][0]['type']);
        $this->assertSame('preserved', $imported['blocks'][0]['data']['anything']);
        $this->assertSame('#', $imported['blocks'][1]['data']['button_url']);
        $this->assertStringNotContainsString('<script', $imported['blocks'][1]['data']['description']);
        $this->assertStringContainsString('Safe copy', $imported['blocks'][1]['data']['description']);
    }

    public function test_builder_saves_inserts_imports_and_deletes_templates(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $page = $this->makePage();
        $this->actingAs($admin);

        $component = Livewire::test(VisualPageBuilder::class, ['record' => $page])
            ->set('templateName', 'Saved Section')
            ->set('templateCategory', PageTemplate::CATEGORY_SECTION)
            ->call('saveSelectedAsTemplate')
            ->assertSet('templateStatus', 'Saved template: Saved Section');

        $template = PageTemplate::query()->firstOrFail();

        $this->assertSame('Saved Section', $template->name);
        $this->assertSame($admin->id, $template->created_by);
        $this->assertCount(1, $template->blocks());
        $this->assertSame('heading', $template->blocks()[0]['type']);

        $component->call('insertTemplate', $template->id);
        $blocks = $component->get('blocks');

        $this->assertCount(2, $blocks);
        $this->assertNotSame($template->blocks()[0]['id'], $blocks[1]['id']);
        $this->assertSame('heading', $blocks[1]['type']);

        $exportPayload = app(BuilderPortabilityService::class)->exportTemplate(
            $template->blocks(),
            $template->name,
            $template->description,
            $template->category,
        );

        $component
            ->set('templateImportJson', $exportPayload)
            ->call('importTemplate')
            ->assertSet('templateImportJson', '');

        $this->assertSame(2, PageTemplate::query()->count());

        $imported = PageTemplate::query()->orderByDesc('id')->firstOrFail();
        $component->call('deleteTemplate', $imported->id);

        $this->assertSame(1, PageTemplate::query()->count());
    }

    public function test_builder_saves_and_inserts_a_whole_page_template(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $page = $this->makePage();
        $this->actingAs($admin);

        $component = Livewire::test(VisualPageBuilder::class, ['record' => $page])
            ->set('templateName', 'Full Page')
            ->set('templateCategory', PageTemplate::CATEGORY_PAGE)
            ->call('savePageAsTemplate');

        $template = PageTemplate::query()->firstOrFail();
        $this->assertSame(PageTemplate::CATEGORY_PAGE, $template->category);
        $this->assertCount(1, $template->blocks());

        $component->call('insertTemplateAt', $template->id, 0);
        $this->assertCount(2, $component->get('blocks'));
    }

    public function test_builder_rejects_invalid_or_unsupported_template_imports(): void
    {
        $admin = $this->makeUser(Role::Administrator);
        $page = $this->makePage();
        $this->actingAs($admin);

        Livewire::test(VisualPageBuilder::class, ['record' => $page])
            ->set('templateImportJson', '{"format":"cms-template-v1","document":{"blocks":[]}}')
            ->call('importTemplate')
            ->assertSet('templateStatus', 'Template import failed: Template must contain at least one block.');

        $this->assertSame(0, PageTemplate::query()->count());
    }
}
