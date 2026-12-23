<?php

namespace Tests\Feature;

use App\Content\Models\Page;
use App\Core\Enums\Role;
use App\Filament\Pages\VisualPageBuilder;
use App\Models\User;
use App\PageBuilder\Blocks\SvgBlock;
use App\PageBuilder\BlockStyleHelper;
use App\PageBuilder\PageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AtomicEditorTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(Role $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function makePage(array $overrides = []): Page
    {
        return Page::query()->create(array_merge([
            'title' => 'Atomic Page',
            'slug' => 'atomic-page-'.uniqid(),
            'status' => Page::STATUS_DRAFT,
            'schema_version' => 1,
            'document' => ['schema_version' => 1, 'blocks' => []],
        ], $overrides));
    }

    public function test_atomic_blocks_render_safely_and_sanitize_svg_and_tags(): void
    {
        $renderer = app(PageRenderer::class);

        // DivBlock enforces HTML tag allowlist (falls back to <div> on <script>)
        $divHtml = $renderer->render([
            'schema_version' => 1,
            'blocks' => [
                ['type' => 'div_block', 'data' => ['tag' => 'script', 'blocks' => []]],
                ['type' => 'flexbox', 'data' => ['direction' => 'row', 'gap' => '1rem', 'blocks' => []]],
                ['type' => 'grid', 'data' => ['columns' => 'repeat(2, minmax(0, 1fr))', 'blocks' => []]],
                ['type' => 'button', 'data' => ['label' => 'Go', 'url' => '/pricing']],
                ['type' => 'tabs', 'data' => ['tabs' => [['title' => 'Overview', 'blocks' => []]]]],
                ['type' => 'accordion', 'data' => ['items' => [['title' => 'FAQ 1', 'open' => true, 'blocks' => []]]]],
            ],
        ]);

        $this->assertStringNotContainsString('<script', $divHtml);
        $this->assertStringContainsString('cms-block--div-block', $divHtml);
        $this->assertStringContainsString('cms-block--flexbox', $divHtml);
        $this->assertStringContainsString('cms-block--grid', $divHtml);
        $this->assertStringContainsString('cms-block--button', $divHtml);
        $this->assertStringContainsString('role="tablist"', $divHtml);
        $this->assertStringContainsString('<details', $divHtml);

        // Button prevents nested <a> when inside_link context is true
        $nestedBtn = $renderer->render([
            'schema_version' => 1,
            'blocks' => [['type' => 'button', 'data' => ['label' => 'No Nested Link', 'url' => '/test']]],
        ], ['inside_link' => true]);
        $this->assertStringNotContainsString('<a ', $nestedBtn);

        // SvgBlock strips <script>, <foreignObject>, external <use>, and on* handlers
        $dirtySvg = '<svg viewBox="0 0 24 24" onload="alert(1)"><script>alert(1)</script><foreignObject><b>x</b></foreignObject><use href="https://evil.com/x.svg#a"/><circle cx="12" cy="12" r="8"/></svg>';
        $cleanSvg = SvgBlock::sanitizeSvg($dirtySvg);
        $this->assertStringNotContainsString('<script', $cleanSvg);
        $this->assertStringNotContainsString('foreignObject', $cleanSvg);
        $this->assertStringNotContainsString('evil.com', $cleanSvg);
        $this->assertStringNotContainsString('onload', $cleanSvg);
        $this->assertStringContainsString('<circle', $cleanSvg);
    }

    public function test_states_custom_css_scoping_and_interactions_reduced_motion(): void
    {
        // States (hover, focus, active)
        $stateCss = BlockStyleHelper::compileSelectorCss('.cms-blk-u1', [
            'base' => ['padding' => '1rem'],
            'states' => [
                'hover' => ['background' => '#f8fafc'],
                'focus' => ['border_color' => '#2563eb'],
                'active' => ['opacity' => '0.8'],
            ],
        ]);
        $this->assertStringContainsString('.cms-blk-u1:hover', $stateCss);
        $this->assertStringContainsString('.cms-blk-u1:focus', $stateCss);
        $this->assertStringContainsString('.cms-blk-u1:active', $stateCss);

        // Custom CSS scoping + dangerous construct rejection
        $scoped = BlockStyleHelper::sanitizeScopedCustomCss('color: red;', 'blk-42');
        $this->assertSame('[data-block-uid="blk-42"] { color: red; }', $scoped);
        $this->assertSame('', BlockStyleHelper::sanitizeScopedCustomCss('@import url("evil.css");', 'blk-42'));
        $this->assertSame('', BlockStyleHelper::sanitizeScopedCustomCss('</style><script>alert(1)</script>', 'blk-42'));

        // Interactions wrapped in prefers-reduced-motion: no-preference + mobile disable
        $motionCss = BlockStyleHelper::compileInteractionCss('.cms-blk-u1', [
            'entrance' => 'fade_up',
            'duration' => 600,
            'delay' => 100,
            'disable_mobile' => true,
        ]);
        $this->assertStringContainsString('@media (prefers-reduced-motion: no-preference)', $motionCss);
        $this->assertStringContainsString('cmsFadeUp 600ms ease 100ms both', $motionCss);
        $this->assertStringContainsString('@media (max-width: 640px)', $motionCss);
    }

    public function test_custom_css_permission_gate_and_global_class_attachment_in_builder(): void
    {
        $page = $this->makePage([
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    ['id' => 'blk-1', 'type' => 'heading', 'schema_version' => 1, 'data' => ['heading' => 'Hi']],
                ],
            ],
        ]);

        // Editor cannot save custom CSS (403)
        $editor = $this->makeUser(Role::Editor);
        $this->actingAs($editor);
        Livewire::test(VisualPageBuilder::class, ['record' => $page])
            ->call('saveCustomCss', 0, 'color: red;')
            ->assertForbidden();

        // Admin can save custom CSS and attach/create GlobalClass
        $admin = $this->makeUser(Role::Administrator);
        $this->actingAs($admin);
        Livewire::test(VisualPageBuilder::class, ['record' => $page])
            ->call('saveCustomCss', 0, 'color: red;')
            ->assertSet('blocks.0.data.custom_css', 'color: red;')
            ->set('newClassName', 'Hero Card')
            ->call('createAndAttachGlobalClass', 0)
            ->assertSet('blocks.0.global_classes.0', 'hero-card');

        $this->assertDatabaseHas('global_classes', ['slug' => 'hero-card']);
    }
}
