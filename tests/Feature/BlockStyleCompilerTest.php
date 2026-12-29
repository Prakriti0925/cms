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

    public function test_compiles_hardened_grid_presets_and_advanced_visual_effects_and_rejects_malicious_css(): void
    {
        $valid = BlockStyleHelper::compileDeclarations([
            'grid_columns' => '280px minmax(0, 1fr)',
            'filter' => 'blur(6px) brightness(115%) hue-rotate(45deg)',
            'backdrop_filter' => 'blur(12px) saturate(140%)',
            'box_shadow' => '0px 4px 12px 0px rgba(15, 23, 42, 0.25), inset 0px 1px 2px 0px rgba(255, 255, 255, 0.5)',
            'text_shadow' => '0px 2px 6px rgba(0, 0, 0, 0.35)',
            'outline_width' => '2px',
            'outline_style' => 'solid',
            'outline_color' => '#4f46e5',
            'outline_offset' => '2px',
            'mix_blend_mode' => 'multiply',
            'background_blend_mode' => 'overlay',
            'clip_path' => 'circle(50% at 50% 50%)',
        ]);

        $this->assertStringContainsString('grid-template-columns: 280px minmax(0, 1fr)', $valid);
        $this->assertStringContainsString('filter: blur(6px) brightness(115%) hue-rotate(45deg)', $valid);
        $this->assertStringContainsString('-webkit-backdrop-filter: blur(12px) saturate(140%)', $valid);
        $this->assertStringContainsString('backdrop-filter: blur(12px) saturate(140%)', $valid);
        $this->assertStringContainsString('box-shadow: 0px 4px 12px 0px rgba(15, 23, 42, 0.25), inset 0px 1px 2px 0px rgba(255, 255, 255, 0.5)', $valid);
        $this->assertStringContainsString('text-shadow: 0px 2px 6px rgba(0, 0, 0, 0.35)', $valid);
        $this->assertStringContainsString('outline-width: 2px', $valid);
        $this->assertStringContainsString('outline-style: solid', $valid);
        $this->assertStringContainsString('outline-color: #4f46e5', $valid);
        $this->assertStringContainsString('outline-offset: 2px', $valid);
        $this->assertStringContainsString('mix-blend-mode: multiply', $valid);
        $this->assertStringContainsString('background-blend-mode: overlay', $valid);
        $this->assertStringContainsString('clip-path: circle(50% at 50% 50%)', $valid);

        $this->assertStringContainsString(
            'grid-template-columns: repeat(auto-fit, minmax(240px, 1fr))',
            BlockStyleHelper::compileDeclarations(['grid_columns' => 'repeat(auto-fit, minmax(240px, 1fr))'])
        );

        $malicious = BlockStyleHelper::compileDeclarations([
            'filter' => 'url(javascript:alert(1))',
            'backdrop_filter' => 'blur(4px); color: red',
            'clip_path' => 'url(#evil)',
            'text_shadow' => '0px 0px 4px red; } body { display: none }',
            'mix_blend_mode' => 'expression(alert(1))',
        ]);
        $this->assertSame('', $malicious);
    }

    public function test_responsive_and_pseudo_state_effects_compile_independently_with_studio_published_parity(): void
    {
        $style = [
            'base' => [
                'normal' => ['filter' => 'brightness(100%)', 'mix_blend_mode' => 'normal'],
                'hover' => ['filter' => 'brightness(115%)', 'box_shadow' => '0px 8px 20px 0px rgba(0, 0, 0, 0.2)'],
            ],
            'tablet' => [
                'normal' => ['backdrop_filter' => 'blur(8px)'],
                'hover' => ['clip_path' => 'circle(50% at 50% 50%)'],
            ],
            'mobile' => [
                'normal' => ['text_shadow' => '0px 1px 2px rgba(0, 0, 0, 0.25)'],
                'focus-visible' => ['outline_width' => '2px', 'outline_style' => 'solid', 'outline_color' => '#4f46e5', 'outline_offset' => '2px'],
            ],
        ];

        $css = BlockStyleHelper::compileSelectorCss('.cms-blk-audit-1', $style);
        $this->assertStringContainsString('.cms-blk-audit-1 { mix-blend-mode: normal; filter: brightness(100%); }', $css);
        $this->assertStringContainsString('.cms-blk-audit-1:hover { box-shadow: 0px 8px 20px 0px rgba(0, 0, 0, 0.2); filter: brightness(115%); }', $css);
        $this->assertStringContainsString('@media (max-width: 1024px)', $css);
        $this->assertStringContainsString('-webkit-backdrop-filter: blur(8px); backdrop-filter: blur(8px)', $css);
        $this->assertStringContainsString('.cms-blk-audit-1:hover { clip-path: circle(50% at 50% 50%); }', $css);
        $this->assertStringContainsString('@media (max-width: 767px)', $css);
        $this->assertStringContainsString('.cms-blk-audit-1:focus-visible { outline-width: 2px; outline-color: #4f46e5; outline-offset: 2px; outline-style: solid; }', $css);

        // Studio vs Published CSS parity via compilePageCss
        $blocks = [['id' => 'audit-1', 'type' => 'heading', 'schema_version' => 1, 'data' => ['heading' => 'Parity', 'style' => $style]]];
        $compiledPageCss = BlockStyleHelper::compilePageCss($blocks);
        $this->assertStringContainsString('@layer cms-global, cms-blocks;', $compiledPageCss);
        $this->assertStringContainsString('.cms-blk-audit-1:focus-visible', $compiledPageCss);
    }

    public function test_compiles_multilayer_backgrounds_conic_gradients_safe_urls_and_rejects_malicious_urls(): void
    {
        $valid = BlockStyleHelper::compileDeclarations([
            'bg_gradient' => 'linear-gradient(135deg, #111827 0%, #4f46e5 100%), conic-gradient(from 45deg, #4f46e5 0%, #06b6d4 100%), url("/storage/hero.jpg")',
            'background_clip' => 'text',
            'background_origin' => 'padding-box',
            'background_blend_mode' => 'overlay',
        ]);

        $this->assertStringContainsString('background-image: linear-gradient(135deg, #111827 0%, #4f46e5 100%), conic-gradient(from 45deg, #4f46e5 0%, #06b6d4 100%), url("/storage/hero.jpg")', $valid);
        $this->assertStringContainsString('-webkit-background-clip: text', $valid);
        $this->assertStringContainsString('background-clip: text', $valid);
        $this->assertStringContainsString('background-origin: padding-box', $valid);
        $this->assertStringContainsString('background-blend-mode: overlay', $valid);

        $malicious = BlockStyleHelper::compileDeclarations([
            'bg_gradient' => 'url("javascript:alert(1)")',
            'background_clip' => 'text; color: red',
        ]);
        $this->assertSame('', $malicious);
    }

    public function test_compiles_advanced_typography_properties_and_multilayer_text_shadows(): void
    {
        $decl = BlockStyleHelper::compileDeclarations([
            'font_style' => 'italic',
            'font_stretch' => 'condensed',
            'font_optical_sizing' => 'auto',
            'text_decoration_color' => '#4f46e5',
            'text_decoration_thickness' => '2px',
            'text_underline_offset' => '4px',
            'text_indent' => '16px',
            'word_break' => 'break-word',
            'overflow_wrap' => 'anywhere',
            'text_overflow' => 'ellipsis',
            'vertical_align' => 'middle',
            'text_shadow' => '0px 2px 4px rgba(0, 0, 0, 0.35), 0px 0px 10px rgba(79, 70, 229, 0.5)',
        ]);

        $this->assertStringContainsString('font-style: italic', $decl);
        $this->assertStringContainsString('font-stretch: condensed', $decl);
        $this->assertStringContainsString('font-optical-sizing: auto', $decl);
        $this->assertStringContainsString('text-decoration-color: #4f46e5', $decl);
        $this->assertStringContainsString('text-decoration-thickness: 2px', $decl);
        $this->assertStringContainsString('text-underline-offset: 4px', $decl);
        $this->assertStringContainsString('text-indent: 16px', $decl);
        $this->assertStringContainsString('word-break: break-word', $decl);
        $this->assertStringContainsString('overflow-wrap: anywhere', $decl);
        $this->assertStringContainsString('text-overflow: ellipsis', $decl);
        $this->assertStringContainsString('vertical-align: middle', $decl);
        $this->assertStringContainsString('text-shadow: 0px 2px 4px rgba(0, 0, 0, 0.35), 0px 0px 10px rgba(79, 70, 229, 0.5)', $decl);

        $bad = BlockStyleHelper::compileDeclarations([
            'font_style' => 'italic; color: red',
            'text_shadow' => '0px 0px 4px url(javascript:alert(1))',
        ]);
        $this->assertSame('', $bad);
    }

    public function test_compiles_advanced_grid_tracks_areas_alignment_and_rejects_malicious_areas(): void
    {
        $decl = BlockStyleHelper::compileDeclarations([
            'grid_columns' => 'minmax(0, 1fr) 2fr 200px',
            'grid_auto_flow' => 'row dense',
            'grid_auto_columns' => 'minmax(120px, 1fr)',
            'grid_auto_rows' => 'auto',
            'grid_template_areas' => '"header header" "sidebar main"',
            'grid_area' => 'sidebar',
            'justify_items' => 'center',
            'place_items' => 'center stretch',
            'place_content' => 'space-between',
            'place_self' => 'center end',
        ]);

        $this->assertStringContainsString('grid-template-columns: minmax(0, 1fr) 2fr 200px', $decl);
        $this->assertStringContainsString('grid-auto-flow: row dense', $decl);
        $this->assertStringContainsString('grid-auto-columns: minmax(120px, 1fr)', $decl);
        $this->assertStringContainsString('grid-auto-rows: auto', $decl);
        $this->assertStringContainsString('grid-template-areas: "header header" "sidebar main"', $decl);
        $this->assertStringContainsString('grid-area: sidebar', $decl);
        $this->assertStringContainsString('justify-items: center', $decl);
        $this->assertStringContainsString('place-items: center stretch', $decl);
        $this->assertStringContainsString('place-content: space-between', $decl);
        $this->assertStringContainsString('place-self: center end', $decl);

        $bad = BlockStyleHelper::compileDeclarations([
            'grid_template_areas' => '"header"; color: red',
            'grid_area' => '123invalid; }',
            'grid_auto_flow' => 'diagonal',
        ]);
        $this->assertSame('', $bad);
    }

    public function test_compiles_css_animations_keyframes_and_prefers_reduced_motion_and_rejects_malicious_values(): void
    {
        $blocks = [[
            'id' => 'anim-1',
            'type' => 'heading',
            'schema_version' => 1,
            'data' => [
                'heading' => 'Animated',
                'style' => [
                    'base' => [
                        'normal' => [
                            'animation_name' => 'cms-slide-up',
                            'animation_duration' => '650ms',
                            'animation_delay' => '100ms',
                            'animation_timing_function' => 'ease-out',
                            'animation_iteration_count' => '1',
                            'animation_direction' => 'normal',
                            'animation_fill_mode' => 'both',
                            'animation_play_state' => 'running',
                        ],
                    ],
                ],
            ],
        ]];

        $css = BlockStyleHelper::compilePageCss($blocks);
        $this->assertStringContainsString('animation-name: cms-slide-up', $css);
        $this->assertStringContainsString('animation-duration: 650ms', $css);
        $this->assertStringContainsString('animation-delay: 100ms', $css);
        $this->assertStringContainsString('@keyframes cms-slide-up', $css);
        $this->assertStringContainsString('@media (prefers-reduced-motion: reduce)', $css);

        $malicious = BlockStyleHelper::compileDeclarations([
            'animation_name' => 'evil; } body { display: none }',
            'animation_duration' => 'expression(alert(1))',
        ]);
        $this->assertSame('', $malicious);
    }
}
