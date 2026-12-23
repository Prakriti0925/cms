<?php

namespace Tests\Feature;

use App\PageBuilder\BlockStyleHelper;
use Tests\TestCase;

class StyleEngineNineAccordionsTest extends TestCase
{
    public function test_canonical_style_schema_compiles_all_nine_accordion_properties_across_breakpoints_and_states(): void
    {
        $css = BlockStyleHelper::compileSelectorCss('.cms-blk-hero-1', [
            'base' => [
                'normal' => [
                    'display' => 'flex',
                    'flex_direction' => 'column',
                    'gap' => '1.5rem',
                    'padding' => '2rem',
                    'margin' => '0 auto',
                    'width' => '100%',
                    'min_height' => '320px',
                    'overflow' => 'hidden',
                    'position' => 'relative',
                    'z_index' => '10',
                    'font_family' => 'var(--cms-font-heading)',
                    'font_size' => '1.25rem',
                    'font_weight' => '700',
                    'background' => '#ffffff',
                    'text_color' => '#0f172a',
                    'border_width' => '1px',
                    'border_style' => 'solid',
                    'border_color' => '#e2e8f0',
                    'border_radius' => '0.75rem',
                    'box_shadow' => 'md',
                    'opacity' => '0.95',
                    'transition' => 'all 200ms ease',
                ],
                'hover' => [
                    'background' => '#f8fafc',
                    'transform' => 'translateY(-2px)',
                ],
                'focus' => [
                    'border_color' => '#2563eb',
                ],
                'active' => [
                    'opacity' => '0.85',
                ],
            ],
            'tablet' => [
                'normal' => ['padding' => '1.5rem'],
            ],
            'mobile' => [
                'normal' => ['padding' => '1rem', 'flex_direction' => 'column'],
            ],
        ]);

        $this->assertStringContainsString('display: flex', $css);
        $this->assertStringContainsString('min-height: 320px', $css);
        $this->assertStringContainsString('overflow: hidden', $css);
        $this->assertStringContainsString('position: relative', $css);
        $this->assertStringContainsString('z-index: 10', $css);
        $this->assertStringContainsString('font-family: var(--cms-font-heading)', $css);
        $this->assertStringContainsString('border-style: solid', $css);
        $this->assertStringContainsString('transition: all 200ms ease', $css);
        $this->assertStringContainsString('.cms-blk-hero-1:hover', $css);
        $this->assertStringContainsString('.cms-blk-hero-1:focus', $css);
        $this->assertStringContainsString('.cms-blk-hero-1:active', $css);
        $this->assertStringContainsString('@media (max-width: 1024px)', $css);
        $this->assertStringContainsString('@media (max-width: 640px)', $css);
    }

    public function test_legacy_flat_style_normalizes_cleanly_into_base_normal(): void
    {
        $normalized = BlockStyleHelper::normalizeStyleSchema([
            'padding' => '2rem',
            'background' => '#ffffff',
            'alignment' => 'center',
        ]);

        $this->assertSame('2rem', $normalized['base']['normal']['padding']);
        $this->assertSame('#ffffff', $normalized['base']['normal']['background']);
        $this->assertSame('center', $normalized['base']['normal']['alignment']);
    }
}
