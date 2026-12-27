<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\PageBuilder\BlockStyleHelper;
use App\PageBuilder\Models\GlobalClass;
use Tests\TestCase;

class BlockStyleCompilerTest extends TestCase
{
    public function test_compiles_responsive_breakpoints_and_pseudo_states(): void
    {
        $css = BlockStyleHelper::compileSelectorCss('.cms-blk-hero1', [
            'base' => [
                'normal' => ['padding' => '40px', 'font_size' => '32px', 'display' => 'flex'],
                'hover' => ['background' => '#111827'],
                'focus-visible' => ['border_color' => '#2563eb'],
            ],
            'tablet' => [
                'normal' => ['padding' => '24px', 'font_size' => '26px'],
            ],
            'mobile' => [
                'normal' => ['padding' => '12px'],
            ],
        ]);

        $this->assertStringContainsString('.cms-blk-hero1 { padding: 40px; font-size: 32px; display: flex; }', $css);
        $this->assertStringContainsString('.cms-blk-hero1:hover { background-color: #111827; }', $css);
        $this->assertStringContainsString('.cms-blk-hero1:focus-visible { border-color: #2563eb; }', $css);
        $this->assertStringContainsString('@media (max-width: 1024px)', $css);
        $this->assertStringContainsString('padding: 24px; font-size: 26px', $css);
        $this->assertStringContainsString('@media (max-width: 767px)', $css);
        $this->assertStringContainsString('padding: 12px', $css);
    }

    public function test_compiles_commercial_css_properties_and_deduplicates_declarations(): void
    {
        $decl = BlockStyleHelper::compileDeclarations([
            'background' => '#ffffff',
            'bg_color' => '#0f172a',
            'column_gap' => '16px',
            'row_gap' => '24px',
            'grid_rows' => 'repeat(2, auto)',
            'flex_grow' => '1',
            'text_transform' => 'uppercase',
            'bg_gradient' => 'linear-gradient(135deg, #111827, #1f2937)',
            'position' => 'fixed',
            'cursor' => 'pointer',
            'border_top_left_radius' => '8px',
            'box_shadow' => 'inset 0px 8px 20px 0px rgba(0, 0, 0, 0.25)',
        ]);

        // Deduplicated: only one background-color declaration
        $this->assertSame(1, substr_count($decl, 'background-color:'));
        $this->assertStringContainsString('background-color: #0f172a', $decl);
        $this->assertStringContainsString('column-gap: 16px', $decl);
        $this->assertStringContainsString('row-gap: 24px', $decl);
        $this->assertStringContainsString('grid-template-rows: repeat(2, auto)', $decl);
        $this->assertStringContainsString('flex-grow: 1', $decl);
        $this->assertStringContainsString('text-transform: uppercase', $decl);
        $this->assertStringContainsString('background-image: linear-gradient(135deg, #111827, #1f2937)', $decl);
        $this->assertStringContainsString('position: fixed', $decl);
        $this->assertStringContainsString('cursor: pointer', $decl);
        $this->assertStringContainsString('border-top-left-radius: 8px', $decl);
        $this->assertStringContainsString('box-shadow: inset 0px 8px 20px 0px rgba(0, 0, 0, 0.25)', $decl);
    }

    public function test_compiles_css_for_nested_blocks_inside_columns_tabs_and_accordions(): void
    {
        $blocks = [
            [
                'id' => 'col-root',
                'type' => 'columns',
                'data' => [
                    'columns' => [
                        [
                            'blocks' => [
                                [
                                    'id' => 'nested-heading',
                                    'type' => 'heading',
                                    'data' => [
                                        'style' => ['base' => ['normal' => ['color' => '#ef4444']]],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'tabs-root',
                'type' => 'tabs',
                'data' => [
                    'tabs' => [
                        [
                            'blocks' => [
                                [
                                    'id' => 'nested-tab-btn',
                                    'type' => 'button',
                                    'data' => [
                                        'style' => ['base' => ['normal' => ['padding' => '10px 20px']]],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $globalClass = new GlobalClass;
        $globalClass->slug = 'card-surface';
        $globalClass->styles = ['base' => ['normal' => ['border_radius' => '12px']]];

        $css = BlockStyleHelper::compilePageCss($blocks, [$globalClass]);

        $this->assertStringContainsString('@layer cms-global, cms-blocks;', $css);
        $this->assertStringContainsString('.cms-cls-card-surface { border-radius: 12px; }', $css);
        $this->assertStringContainsString('.cms-blk-nested-heading { color: #ef4444; }', $css);
        $this->assertStringContainsString('.cms-blk-nested-tab-btn { padding: 10px 20px; }', $css);
    }

    public function test_rejects_malicious_css_and_oversized_custom_css(): void
    {
        $decl = BlockStyleHelper::compileDeclarations([
            'color' => 'red; background: url(javascript:alert(1))',
            'padding' => '10px } body { display: none',
            'bg_gradient' => 'url(https://evil.example/track.png)',
        ]);

        $this->assertSame('', $decl);

        $badCustomCss = [
            '@import url("https://evil.example/a.css");',
            'a { background: expression(alert(1)); }',
            'a { behavior: url(xss.htc); }',
            'a { -moz-binding: url("http://evil.example/xss.xml#xss"); }',
            'a { background: \6a avascript:alert(1); }',
            '} body { display: none; } .x {',
            '</style><script>alert(1)</script>',
            str_repeat('a { color: red; } ', 2000),
        ];

        foreach ($badCustomCss as $payload) {
            $this->assertSame('', BlockStyleHelper::sanitizeScopedCustomCss($payload, 'blk-1'));
        }
    }

    public function test_interaction_css_uses_centralized_mobile_breakpoint_and_compiles_500_blocks_fast(): void
    {
        $interactionCss = BlockStyleHelper::compileInteractionCss('.cms-blk-hero', [
            'entrance' => 'fade_up',
            'duration' => 400,
            'delay' => 50,
            'disable_mobile' => true,
        ]);

        $this->assertStringContainsString('@media (max-width: 767px)', $interactionCss);

        $blocks = [];
        for ($i = 0; $i < 500; $i++) {
            $blocks[] = [
                'id' => 'perf-'.$i,
                'type' => 'heading',
                'data' => [
                    'style' => [
                        'base' => ['normal' => ['padding' => '16px', 'color' => '#111827']],
                        'tablet' => ['normal' => ['padding' => '12px']],
                        'mobile' => ['normal' => ['padding' => '8px']],
                    ],
                ],
            ];
        }

        $start = microtime(true);
        $compiled = BlockStyleHelper::compilePageCss($blocks);
        $elapsedMs = (microtime(true) - $start) * 1000;

        $this->assertStringContainsString('.cms-blk-perf-499', $compiled);
        $this->assertLessThan(500.0, $elapsedMs);
    }

    public function test_compiles_all_distinct_font_weights_from_300_to_800(): void
    {
        foreach (['300', '400', '500', '600', '700', '800'] as $weight) {
            $decl = BlockStyleHelper::compileDeclarations(['font_weight' => $weight]);
            $this->assertSame("font-weight: {$weight}", $decl);
        }
    }

    public function test_compiles_fluid_typography_clamp_and_text_wrap_and_rejects_invalid_values(): void
    {
        $valid = BlockStyleHelper::compileDeclarations([
            'font_size' => 'clamp(1.25rem, 1rem + 2vw, 3rem)',
            'text_wrap' => 'balance',
        ]);
        $this->assertStringContainsString('font-size: clamp(1.25rem, 1rem + 2vw, 3rem)', $valid);
        $this->assertStringContainsString('text-wrap: balance', $valid);

        $invalid = BlockStyleHelper::compileDeclarations([
            'font_size' => 'clamp(1rem, expression(alert(1)), 3rem)',
            'text_wrap' => 'invalid-wrap',
        ]);
        $this->assertSame('', $invalid);
    }

    public function test_compiles_all_positioning_modes_offsets_and_z_index(): void
    {
        foreach (['static', 'relative', 'absolute', 'sticky', 'fixed'] as $mode) {
            $decl = BlockStyleHelper::compileDeclarations([
                'position' => $mode,
                'top' => '16px',
                'right' => '0px',
                'bottom' => 'auto',
                'left' => '-8px',
                'z_index' => '20',
            ]);
            $this->assertStringContainsString("position: {$mode}", $decl);
            $this->assertStringContainsString('top: 16px', $decl);
            $this->assertStringContainsString('left: -8px', $decl);
            $this->assertStringContainsString('z-index: 20', $decl);
        }

        $bad = BlockStyleHelper::compileDeclarations([
            'position' => 'floating',
            'z_index' => '999999',
        ]);
        $this->assertSame('', $bad);
    }

    public function test_compiles_valid_object_position_and_rejects_invalid_values(): void
    {
        $this->assertSame('object-position: 50% 50%', BlockStyleHelper::compileDeclarations(['object_position' => '50% 50%']));
        $this->assertSame('object-position: 0% 100%', BlockStyleHelper::compileDeclarations(['object_position' => '0% 100%']));
        $this->assertSame('object-position: left top', BlockStyleHelper::compileDeclarations(['object_position' => 'left top']));
        $this->assertSame('', BlockStyleHelper::compileDeclarations(['object_position' => '250% 50%']));
        $this->assertSame('', BlockStyleHelper::compileDeclarations(['object_position' => '50% 50%; color: red']));
    }

    public function test_compiles_grid_item_column_and_row_spans_and_rejects_invalid_values(): void
    {
        $valid = BlockStyleHelper::compileDeclarations([
            'grid_column' => 'span 2',
            'grid_row' => '1 / 3',
        ]);
        $this->assertStringContainsString('grid-column: span 2', $valid);
        $this->assertStringContainsString('grid-row: 1 / 3', $valid);
        $this->assertSame('grid-column: 1 / -1', BlockStyleHelper::compileDeclarations(['grid_column' => '1 / -1']));
        $this->assertSame('', BlockStyleHelper::compileDeclarations(['grid_column' => 'span 99; color: red']));
    }
}
