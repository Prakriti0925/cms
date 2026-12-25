<?php

namespace Tests\Feature;

use App\Content\Models\Menu;
use App\Content\Models\Page;
use App\Core\Audit\AuditLogger;
use App\Core\Enums\Role;
use App\Models\User;
use App\PageBuilder\BlockDefinition;
use App\PageBuilder\BlockMigrator;
use App\PageBuilder\BlockRegistry;
use App\PageBuilder\DocumentSchema;
use App\PageBuilder\Exceptions\InvalidDocumentSchemaException;
use App\PageBuilder\PageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StepOneVerificationGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_route_renders_default_theme_layout_without_errors(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('--cms-color-primary', false);
        $response->assertSee('--cms-font-sans', false);
        $response->assertSee('--cms-logo-height', false);
        $response->assertSee('class="skip-link"', false);
        $response->assertSee(':focus-visible', false);
        $response->assertSee('role="banner"', false);
        $response->assertSee('id="main-content"', false);
        $response->assertSee('role="contentinfo"', false);

        Menu::query()->create([
            'name' => 'Main Navigation',
            'location' => 'primary',
            'items' => [
                ['label' => 'Docs', 'url' => '/docs'],
                ['label' => 'Blog', 'url' => '/blog'],
            ],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Docs')
            ->assertSee('/docs', false);

        // Missing block view renders safely with no variables passed.
        $emptyFallback = view('theme::blocks.missing')->render();
        $this->assertStringContainsString('data-block-type="unknown"', $emptyFallback);
        $this->assertStringContainsString('data-schema-version="1"', $emptyFallback);
        $this->assertStringContainsString('data-fallback-reason="missing"', $emptyFallback);
    }

    public function test_administrator_can_access_filament_admin_panel(): void
    {
        $admin = User::factory()->create([
            'role' => Role::Administrator,
        ]);

        $this->get('/admin/login')->assertOk();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();
    }

    public function test_slug_collision_and_scheduled_publishing_scopes_work(): void
    {
        $first = Page::query()->create([
            'title' => 'About Us',
            'status' => Page::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);

        $second = Page::query()->create([
            'title' => 'About Us',
            'status' => Page::STATUS_SCHEDULED,
            'published_at' => now()->addHour(),
        ]);

        $this->assertSame('about-us', $first->slug);
        $this->assertSame('about-us-2', $second->slug);
        $this->assertSame([$first->id], Page::query()->published()->pluck('id')->all());
        $this->assertSame([$second->id], Page::query()->scheduled()->pluck('id')->all());

        // Scheduled with null published_at must not be treated as published.
        $scheduledNoDate = Page::query()->create([
            'title' => 'No Date Scheduled',
            'status' => Page::STATUS_SCHEDULED,
            'published_at' => null,
        ]);
        $this->assertFalse($scheduledNoDate->isPublished());
        $this->assertNotContains($scheduledNoDate->id, Page::query()->published()->pluck('id')->all());

        // Soft-deleted records still reserve their unique slug.
        $first->delete();
        $third = Page::query()->create(['title' => 'About Us']);
        $this->assertSame('about-us-3', $third->slug);

        // Atomic revision creation with is_autosave support.
        $rev1 = $third->createRevision(null, 'Initial save', false);
        $rev2 = $third->createRevision(null, 'Autosave', true);
        $this->assertSame(1, $rev1->version);
        $this->assertFalse($rev1->is_autosave);
        $this->assertSame(2, $rev2->version);
        $this->assertTrue($rev2->is_autosave);
        $this->assertSame($rev2->id, $third->current_revision_id);
    }

    public function test_audit_logger_writes_entries_and_policies_enforce_rbac(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $author = User::factory()->create(['role' => Role::Author]);

        $page = Page::query()->create([
            'title' => 'Policy Test',
            'author_id' => $author->id,
        ]);

        $log = app(AuditLogger::class)->record('page.created', $page, ['title' => $page->title], $admin);

        $this->assertDatabaseHas('audit_logs', [
            'id' => $log->id,
            'actor_id' => $admin->id,
            'action' => 'page.created',
            'auditable_id' => $page->id,
        ]);

        $this->assertTrue($admin->can('publish', $page));
        $this->assertFalse($author->can('publish', $page));
        $this->assertTrue($author->can('update', $page));
        $this->assertTrue($author->can('view', $page));
        $this->assertTrue($admin->can('restore', $page));
        $this->assertTrue($admin->can('forceDelete', $page));
        $this->assertFalse($author->can('restore', $page));
        $this->assertFalse($author->can('forceDelete', $page));
        $this->assertTrue($admin->can('viewAny', $log::class));
        $this->assertFalse($author->can('viewAny', $log::class));

        $otherAuthor = User::factory()->create(['role' => Role::Author]);
        $this->assertFalse($otherAuthor->can('view', $page));

        $page->update(['status' => Page::STATUS_PUBLISHED, 'published_at' => now()->subMinute()]);
        $this->assertTrue($otherAuthor->can('view', $page));
    }

    public function test_audit_log_entries_are_immutable_at_model_level(): void
    {
        $log = app(AuditLogger::class)->record('system.boot');

        try {
            $log->update(['action' => 'tampered']);
            $this->fail('Expected LogicException when updating an AuditLog.');
        } catch (\LogicException $e) {
            $this->assertSame('AuditLog entries are immutable.', $e->getMessage());
        }

        try {
            $log->delete();
            $this->fail('Expected LogicException when deleting an AuditLog.');
        } catch (\LogicException $e) {
            $this->assertSame('AuditLog entries cannot be deleted.', $e->getMessage());
        }
    }

    public function test_page_builder_validates_schema_migrates_blocks_and_renders_missing_block_fallback(): void
    {
        $renderer = app(PageRenderer::class);

        $document = [
            'schema_version' => 1,
            'blocks' => [
                [
                    'type' => 'unknown_block',
                    'schema_version' => 1,
                    'data' => [],
                ],
            ],
        ];

        $html = $renderer->render($document, ['editor_mode' => true]);

        $this->assertStringContainsString('cms-block--missing', $html);
        $this->assertStringContainsString('data-block-type="unknown_block"', $html);

        $publicHtml = $renderer->render($document);

        $this->assertStringContainsString('<!-- cms:block-unavailable:unknown_block -->', $publicHtml);
        $this->assertStringNotContainsString('data-block-type=', $publicHtml);

        $migrator = new BlockMigrator;
        $migrator->register('hero', 1, fn (array $data): array => [
            'heading' => $data['title'] ?? '',
        ]);

        $definition = new class extends BlockDefinition
        {
            public function type(): string
            {
                return 'hero';
            }

            public function label(): string
            {
                return 'Hero';
            }

            public function view(): string
            {
                return 'theme::blocks.missing';
            }

            public function schemaVersion(): int
            {
                return 2;
            }
        };

        $upgraded = $migrator->migrate($definition, ['title' => 'Hello'], 1);
        $this->assertSame(['heading' => 'Hello'], $upgraded);

        // Indexed lists in normalize() are replaced wholesale instead of merged by numeric key.
        $galleryDefinition = new class extends BlockDefinition
        {
            public function type(): string
            {
                return 'gallery';
            }

            public function label(): string
            {
                return 'Gallery';
            }

            public function view(): string
            {
                return 'theme::blocks.missing';
            }

            public function defaultData(): array
            {
                return [
                    'settings' => ['columns' => 3, 'gap' => 'md'],
                    'items' => ['a.jpg', 'b.jpg', 'c.jpg'],
                ];
            }
        };

        $normalized = $galleryDefinition->normalize([
            'settings' => ['columns' => 2],
            'items' => ['only.jpg'],
        ]);
        $this->assertSame(['columns' => 2, 'gap' => 'md'], $normalized['settings']);
        $this->assertSame(['only.jpg'], $normalized['items']);

        // Duplicate registration throws unless $overwrite is true.
        $registry = new BlockRegistry;
        $registry->register($definition);
        try {
            $registry->register($definition);
            $this->fail('Expected InvalidArgumentException on duplicate block registration.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('already registered', $e->getMessage());
        }

        // PageRenderer catches block schema mismatch and renders fallback instead of crashing.
        $resilientRenderer = new PageRenderer($registry, new BlockMigrator, new DocumentSchema($registry));
        $fallbackHtml = $resilientRenderer->render([
            'schema_version' => 1,
            'blocks' => [
                ['type' => 'hero', 'schema_version' => 99, 'data' => []],
            ],
        ]);
        $this->assertStringContainsString('data-fallback-reason="schema_mismatch"', $fallbackHtml);

        $this->expectException(InvalidDocumentSchemaException::class);
        (new DocumentSchema($registry))->validate(['schema_version' => 99, 'blocks' => []]);
    }
}
