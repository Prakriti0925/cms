<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Enums\Role;
use App\Models\User;
use App\PageBuilder\Models\BlockPreset;
use App\PageBuilder\PageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReusableComponentSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_component_synchronizes_linked_instances_while_preserving_overrides_and_detached_instances(): void
    {
        $editor = User::factory()->create(['role' => Role::Editor]);
        $admin = User::factory()->create(['role' => Role::Administrator]);

        $master = BlockPreset::query()->create([
            'name' => 'Global Hero CTA',
            'block_type' => 'heading',
            'schema_version' => 1,
            'sync_mode' => BlockPreset::SYNC_LINKED,
            'data' => [
                'heading' => 'Master Heading v1',
                'level' => 'h2',
            ],
            'created_by' => $admin->getKey(),
        ]);

        // Non-admin Editor cannot overwrite master component
        $this->actingAs($editor)
            ->putJson("/admin/api/builder/components/{$master->id}", [
                'data' => ['heading' => 'Hacked', 'level' => 'h2'],
            ])
            ->assertForbidden();

        // Admin updates Master Component -> v2
        $this->actingAs($admin)
            ->putJson("/admin/api/builder/components/{$master->id}", [
                'name' => 'Global Hero CTA',
                'data' => [
                    'heading' => 'Master Heading v2',
                    'level' => 'h2',
                ],
            ])
            ->assertOk()
            ->assertJsonPath('component.data.heading', 'Master Heading v2');

        $renderer = app(PageRenderer::class);

        // 1. Linked instance without overrides receives Master v2
        $htmlLinked = $renderer->render([
            'schema_version' => 1,
            'blocks' => [
                [
                    'id' => 'inst-1',
                    'type' => 'heading',
                    'schema_version' => 1,
                    'preset_id' => $master->id,
                    'sync_mode' => BlockPreset::SYNC_LINKED,
                    'data' => ['heading' => 'Old'],
                ],
            ],
        ]);
        $this->assertStringContainsString('Master Heading v2', $htmlLinked);

        // 2. Linked instance WITH local override preserves its override
        $htmlOverridden = $renderer->render([
            'schema_version' => 1,
            'blocks' => [
                [
                    'id' => 'inst-2',
                    'type' => 'heading',
                    'schema_version' => 1,
                    'preset_id' => $master->id,
                    'sync_mode' => BlockPreset::SYNC_LINKED,
                    'overrides' => ['heading' => 'Instance Custom Override'],
                    'data' => ['heading' => 'Old'],
                ],
            ],
        ]);
        $this->assertStringContainsString('Instance Custom Override', $htmlOverridden);

        // 3. Detached instance does NOT synchronize with Master v2
        $htmlDetached = $renderer->render([
            'schema_version' => 1,
            'blocks' => [
                [
                    'id' => 'inst-3',
                    'type' => 'heading',
                    'schema_version' => 1,
                    'preset_id' => $master->id,
                    'sync_mode' => BlockPreset::SYNC_DETACHED,
                    'data' => ['heading' => 'Detached Snapshot v1', 'level' => 'h2'],
                ],
            ],
        ]);
        $this->assertStringContainsString('Detached Snapshot v1', $htmlDetached);
        $this->assertStringNotContainsString('Master Heading v2', $htmlDetached);

        // Editor can list components
        $this->actingAs($editor)
            ->getJson('/admin/api/builder/components')
            ->assertOk()
            ->assertJsonPath('components.0.name', 'Global Hero CTA');

        // Admin can delete component
        $this->actingAs($admin)
            ->deleteJson("/admin/api/builder/components/{$master->id}")
            ->assertOk()
            ->assertJsonPath('deleted', $master->id);
    }
}
