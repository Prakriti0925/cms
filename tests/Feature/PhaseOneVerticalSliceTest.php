<?php

namespace Tests\Feature;

use App\Content\Models\Page;
use App\Core\Enums\Role;
use App\Core\Models\SiteSetting;
use App\Filament\Pages\ExportBackup;
use App\Models\User;
use App\PageBuilder\BlockRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseOneVerticalSliceTest extends TestCase
{
    use RefreshDatabase;

    public function test_starter_blocks_are_registered_and_rendered_by_page_controller(): void
    {
        $registry = app(BlockRegistry::class);

        $this->assertTrue($registry->has('hero'));
        $this->assertTrue($registry->has('text'));
        $this->assertTrue($registry->has('cta'));

        Page::query()->create([
            'title' => 'Home',
            'slug' => 'home',
            'status' => Page::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    [
                        'type' => 'hero',
                        'schema_version' => 1,
                        'data' => [
                            'eyebrow' => 'Phase 1',
                            'heading' => 'Modular Laravel CMS',
                            'subheading' => 'Built with Filament 5',
                            'cta_label' => 'Learn More',
                            'cta_url' => '/about',
                        ],
                    ],
                    [
                        'type' => 'text',
                        'schema_version' => 1,
                        'data' => [
                            'heading' => 'Overview',
                            'body' => 'Clean vertical slice.',
                        ],
                    ],
                    [
                        'type' => 'cta',
                        'schema_version' => 1,
                        'data' => [
                            'heading' => 'Start Building',
                            'button_label' => 'Open Admin',
                            'button_url' => '/admin',
                        ],
                    ],
                ],
            ],
        ]);

        Page::query()->create([
            'title' => 'Secret Draft',
            'slug' => 'secret-draft',
            'status' => Page::STATUS_DRAFT,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Modular Laravel CMS')
            ->assertSee('Clean vertical slice.')
            ->assertSee('Start Building');

        $this->get('/home')
            ->assertOk()
            ->assertSee('Modular Laravel CMS');

        $this->get('/secret-draft')->assertNotFound();
    }

    public function test_theme_tokens_from_site_settings_render_in_default_layout(): void
    {
        SiteSetting::setValue('theme.tokens', [
            '--cms-color-primary' => '#059669',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('--cms-color-primary: #059669;', false);
    }

    public function test_filament_admin_resources_and_pages_enforce_rbac(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $author = User::factory()->create(['role' => Role::Author]);

        foreach ([
            '/admin/pages',
            '/admin/posts',
            '/admin/categories',
            '/admin/tags',
            '/admin/media',
            '/admin/menus',
            '/admin/users',
            '/admin/site-settings',
            '/admin/export-backup',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $this->actingAs($author)->get('/admin/pages')->assertOk();
        $this->actingAs($author)->get('/admin/posts')->assertOk();
        $this->actingAs($author)->get('/admin/users')->assertForbidden();
        $this->actingAs($author)->get('/admin/menus')->assertForbidden();
        $this->actingAs($author)->get('/admin/site-settings')->assertForbidden();
        $this->actingAs($author)->get('/admin/export-backup')->assertForbidden();
    }

    public function test_export_backup_writes_json_snapshot_to_private_exports_disk_and_logs_audit(): void
    {
        Storage::fake('exports');

        $admin = User::factory()->create(['role' => Role::Administrator]);
        $this->actingAs($admin);

        $page = new ExportBackup;
        $filename = $page->exportJson();

        Storage::disk('exports')->assertExists($filename);

        $decoded = json_decode(Storage::disk('exports')->get($filename), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('pages', $decoded);
        $this->assertArrayHasKey('posts', $decoded);
        $this->assertArrayHasKey('site_settings', $decoded);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'backup.exported',
        ]);
    }
}
