<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Enums\Role;
use App\Models\User;
use App\PageBuilder\BlockStyleHelper;
use App\PageBuilder\DesignSystemService;
use App\PageBuilder\PageAssetCollector;
use App\PageBuilder\PageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesignSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_persists_creates_edits_deletes_tokens_and_compiles_root_css(): void
    {
        $service = app(DesignSystemService::class);
        $defaults = $service->getTokens();

        $this->assertSame('#2563eb', $defaults['colors']['primary']);
        $this->assertSame('1rem', $defaults['spacing']['md']);

        // Edit primary color, add custom color & spacing token, remove warning
        $updated = $defaults;
        $updated['colors']['primary'] = '#0ea5e9';
        $updated['colors']['brand-indigo'] = '#4f46e5';
        unset($updated['colors']['warning']);
        $updated['spacing']['3xl'] = '4rem';

        $saved = $service->saveTokens($updated);

        $this->assertSame('#0ea5e9', $saved['colors']['primary']);
        $this->assertSame('#4f46e5', $saved['colors']['brand-indigo']);
        $this->assertArrayNotHasKey('warning', $saved['colors']);
        $this->assertSame('4rem', $saved['spacing']['3xl']);

        // Reload from SiteSetting persistence
        $reloaded = $service->getTokens();
        $this->assertSame('#0ea5e9', $reloaded['colors']['primary']);

        $rootCss = $service->compileRootCss();
        $this->assertStringContainsString('--cms-color-primary: #0ea5e9;', $rootCss);
        $this->assertStringContainsString('--cms-color-brand-indigo: #4f46e5;', $rootCss);
        $this->assertStringContainsString('--cms-space-3xl: 4rem;', $rootCss);
        $this->assertStringNotContainsString('--cms-color-warning:', $rootCss);
    }

    public function test_rejects_malicious_token_keys_and_values(): void
    {
        $service = app(DesignSystemService::class);

        $saved = $service->saveTokens([
            'colors' => [
                'primary' => '#2563eb; background: url(javascript:alert(1))',
                'bad key!' => '#ffffff',
                'safe' => '#10b981',
            ],
            'spacing' => [
                'xss' => '10px } body { display: none',
                'md' => '1rem',
            ],
        ]);

        $this->assertSame(['safe' => '#10b981'], $saved['colors']);
        $this->assertSame(['md' => '1rem'], $saved['spacing']);
    }

    public function test_block_style_helper_compiles_design_token_references(): void
    {
        $decl = BlockStyleHelper::compileDeclarations([
            'color' => 'var(--cms-color-primary)',
            'background' => 'var(--cms-color-surface)',
            'padding' => 'var(--cms-space-lg)',
            'margin_top' => 'var(--cms-space-md)',
            'gap' => 'var(--cms-space-sm)',
            'border_radius' => 'var(--cms-radius-md)',
            'box_shadow' => 'var(--cms-shadow-md)',
        ]);

        $this->assertStringContainsString('color: var(--cms-color-primary)', $decl);
        $this->assertStringContainsString('background-color: var(--cms-color-surface)', $decl);
        $this->assertStringContainsString('padding: var(--cms-space-lg)', $decl);
        $this->assertStringContainsString('margin-top: var(--cms-space-md)', $decl);
        $this->assertStringContainsString('gap: var(--cms-space-sm)', $decl);
        $this->assertStringContainsString('border-radius: var(--cms-radius-md)', $decl);
        $this->assertStringContainsString('box-shadow: var(--cms-shadow-md)', $decl);
    }

    public function test_page_renderer_emits_root_design_tokens_for_published_rendering(): void
    {
        $service = app(DesignSystemService::class);
        $tokens = $service->getTokens();
        $tokens['colors']['primary'] = '#7c3aed';
        $service->saveTokens($tokens);

        $renderer = app(PageRenderer::class);
        $renderer->render([
            'schema_version' => 1,
            'blocks' => [
                [
                    'id' => 'hero-1',
                    'type' => 'heading',
                    'schema_version' => 1,
                    'data' => [
                        'text' => 'Design System Test',
                        'style' => ['base' => ['normal' => ['color' => 'var(--cms-color-primary)']]],
                    ],
                ],
            ],
        ]);

        $compiledCss = app(PageAssetCollector::class)->compiledCss();
        $this->assertStringContainsString('--cms-color-primary: #7c3aed;', $compiledCss);
        $this->assertStringContainsString('.cms-blk-hero-1 { color: var(--cms-color-primary); }', $compiledCss);
    }

    public function test_design_system_api_enforces_authentication_and_admin_authorization(): void
    {
        $this->getJson('/admin/api/builder/design-system')->assertUnauthorized();
        $this->putJson('/admin/api/builder/design-system', ['tokens' => ['colors' => ['primary' => '#111111']]])
            ->assertUnauthorized();

        $editor = User::factory()->create(['role' => Role::Editor]);
        $admin = User::factory()->create(['role' => Role::Administrator]);

        // Editors can read tokens but cannot overwrite global site tokens.
        $this->actingAs($editor)
            ->getJson('/admin/api/builder/design-system')
            ->assertOk()
            ->assertJsonStructure(['tokens' => ['colors', 'spacing', 'radii', 'shadows'], 'root_css']);

        $this->actingAs($editor)
            ->putJson('/admin/api/builder/design-system', [
                'tokens' => ['colors' => ['primary' => '#111111']],
            ])
            ->assertForbidden();

        // Administrators can update tokens and receive updated root_css.
        $this->actingAs($admin)
            ->putJson('/admin/api/builder/design-system', [
                'tokens' => [
                    'colors' => ['primary' => '#059669'],
                    'spacing' => ['md' => '1.25rem'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('tokens.colors.primary', '#059669')
            ->assertJsonPath('tokens.spacing.md', '1.25rem');

        $this->actingAs($admin)
            ->getJson('/admin/api/builder/design-system')
            ->assertOk()
            ->assertJsonPath('tokens.colors.primary', '#059669');
    }
}
