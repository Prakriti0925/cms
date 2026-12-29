<?php

namespace Tests\Feature;

use App\Core\Enums\Role;
use App\Models\User;
use App\PageBuilder\Models\StylePreset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StylePresetApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_list_and_delete_personal_and_shared_presets(): void
    {
        $owner = User::factory()->create(['role' => Role::Administrator]);
        $other = User::factory()->create(['role' => Role::Editor]);

        // Owner creates a personal preset and a shared team preset
        $this->actingAs($owner)
            ->postJson('/admin/api/builder/style-presets', [
                'name' => 'Owner Personal Card',
                'category' => 'Cards',
                'visibility' => 'personal',
                'style' => ['base' => ['normal' => ['padding' => '24px']]],
            ])
            ->assertCreated()
            ->assertJsonPath('preset.name', 'Owner Personal Card')
            ->assertJsonPath('preset.visibility', 'personal');

        $this->actingAs($owner)
            ->postJson('/admin/api/builder/style-presets', [
                'name' => 'Team Hero Style',
                'category' => 'Hero',
                'visibility' => 'shared',
                'style' => ['base' => ['normal' => ['padding' => '64px']]],
            ])
            ->assertCreated()
            ->assertJsonPath('preset.visibility', 'shared');

        // Other user sees Team Hero Style but NOT Owner Personal Card
        $res = $this->actingAs($other)
            ->getJson('/admin/api/builder/style-presets')
            ->assertOk();

        $names = collect($res->json('presets'))->pluck('name')->all();
        $this->assertContains('Team Hero Style', $names);
        $this->assertNotContains('Owner Personal Card', $names);

        // Other user cannot delete Owner's personal preset
        $personal = StylePreset::query()->where('name', 'Owner Personal Card')->firstOrFail();
        $this->actingAs($other)
            ->deleteJson("/admin/api/builder/style-presets/{$personal->id}")
            ->assertForbidden();

        // Owner can delete their own personal preset
        $this->actingAs($owner)
            ->deleteJson("/admin/api/builder/style-presets/{$personal->id}")
            ->assertOk()
            ->assertJsonPath('deleted', true);
    }

    public function test_rejects_malicious_css_in_style_preset_payload(): void
    {
        $user = User::factory()->create(['role' => Role::Administrator]);

        $this->actingAs($user)
            ->postJson('/admin/api/builder/style-presets', [
                'name' => 'Malicious Preset',
                'category' => 'Cards',
                'visibility' => 'personal',
                'style' => [
                    'base' => [
                        'normal' => [
                            'bg_gradient' => 'url(https://evil.example/x.png)',
                        ],
                    ],
                ],
            ])
            ->assertUnprocessable();
    }
}
