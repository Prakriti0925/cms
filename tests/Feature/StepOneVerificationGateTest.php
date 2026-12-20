<?php

namespace Tests\Feature;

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
        $response->assertSee('role="banner"', false);
        $response->assertSee('id="main-content"', false);
        $response->assertSee('role="contentinfo"', false);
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
        $this->assertTrue($admin->can('viewAny', $log::class));
        $this->assertFalse($author->can('viewAny', $log::class));
    }

    public function test_page_builder_validates_schema_migrates_blocks_and_renders_missing_block_fallback(): void
    {
        $renderer = app(PageRenderer::class);

        $html = $renderer->render([
            'schema_version' => 1,
            'blocks' => [
                [
                    'type' => 'unknown_block',
                    'schema_version' => 1,
                    'data' => [],
                ],
            ],
        ]);

        $this->assertStringContainsString('cms-block--missing', $html);
        $this->assertStringContainsString('data-block-type="unknown_block"', $html);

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

        $this->expectException(InvalidDocumentSchemaException::class);
        (new DocumentSchema)->validate(['schema_version' => 99, 'blocks' => []]);
    }
}
