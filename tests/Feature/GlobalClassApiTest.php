<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Enums\Role;
use App\Models\User;
use App\PageBuilder\Models\GlobalClass;
use App\PageBuilder\PageAssetCollector;
use App\PageBuilder\PageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalClassApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_classes_api_enforces_admin_permissions_and_crud_lifecycle(): void
    {
        $editor = User::factory()->create(['role' => Role::Editor]);
        $admin = User::factory()->create(['role' => Role::Administrator]);

        $this->actingAs($editor)
            ->postJson('/admin/api/builder/global-classes', [
                'name' => 'Button Primary',
                'slug' => 'button-primary',
                'category' => 'components',
                'styles' => ['base' => ['normal' => ['background' => 'var(--cms-color-primary)']]],
            ])
            ->assertForbidden();

        // Admin creates reusable Client-First class referencing global color token
        $this->actingAs($admin)
            ->postJson('/admin/api/builder/global-classes', [
                'name' => 'Button Primary',
                'slug' => 'button-primary',
                'category' => 'components',
                'styles' => [
                    'base' => [
                        'normal' => ['background' => 'var(--cms-color-primary)', 'padding' => 'var(--cms-space-md)'],
                        'hover' => ['opacity' => '0.9'],
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('class.slug', 'button-primary');

        // Editor can list classes
        $this->actingAs($editor)
            ->getJson('/admin/api/builder/global-classes')
            ->assertOk()
            ->assertJsonPath('classes.0.slug', 'button-primary');

        // Verify PageRenderer compiles global class in @layer cms-global and per-block override unlayered
        app(PageRenderer::class)->render([
            'schema_version' => 1,
            'blocks' => [
                [
                    'id' => 'btn-1',
                    'type' => 'heading',
                    'schema_version' => 1,
                    'global_classes' => ['button-primary'],
                    'data' => [
                        'heading' => 'CTA',
                        'style' => ['base' => ['normal' => ['border_radius' => '999px']]],
                    ],
                ],
            ],
        ]);

        $css = app(PageAssetCollector::class)->compiledCss();
        $this->assertStringContainsString('@layer cms-global', $css);
        $this->assertStringContainsString('.cms-cls-button-primary { padding: var(--cms-space-md); background-color: var(--cms-color-primary); }', $css);
        $this->assertStringContainsString('.cms-blk-btn-1 { border-radius: 999px; }', $css);

        // Admin deletes custom class
        $this->actingAs($admin)
            ->deleteJson('/admin/api/builder/global-classes/button-primary')
            ->assertOk()
            ->assertJsonPath('deleted', 'button-primary');

        $this->assertSame(0, GlobalClass::query()->where('slug', 'button-primary')->count());
    }
}
