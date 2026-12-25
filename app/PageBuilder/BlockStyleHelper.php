<?php

namespace App\PageBuilder;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class BlockStyleHelper
{
    public const SHADOW_PRESETS = [
        'none' => 'none',
        'sm' => '0 1px 2px 0 rgba(0, 0, 0, 0.05)',
        'md' => '0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1)',
        'lg' => '0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1)',
        'xl' => '0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1)',
    ];

    public const MAX_WIDTHS = [
        'narrow' => '42rem',
        'default' => '64rem',
        'wide' => '80rem',
        'full' => '100%',
    ];

    /**
     * Compile a strictly allowlisted CSS declaration string from a property map.
     * Rejects any injection tokens (;, {, }, <, >, url(, expression(, javascript:).
     *
     * @param  array<string, mixed>  $props
     */
    public static function compileDeclarations(array $props): string
    {
        $rules = [];

        $isSafe = static function (mixed $v): bool {
            if (! is_string($v) && ! is_numeric($v)) {
                return false;
            }
            $s = trim((string) $v);
            if ($s === '' || preg_match('/[;{}<>`]|url\s*\(|expression\s*\(|javascript:/i', $s)) {
                return false;
            }

            return true;
        };

        $spacingRx = '/^-?[0-9.]+(?:rem|px|em|%|vh|vw)?(?:\s+-?[0-9.]+(?:rem|px|em|%|vh|vw)?){0,3}$/i';
        $colorRx = '/^(?:#[0-9a-f]{3,8}|rgba?\(\s*[0-9.,%\s]+\)|var\(--cms-[a-z0-9-]+\)|transparent|inherit)$/i';

        $sizeRx = '/^(?:auto|fit-content|min-content|max-content|none|[0-9.]+(?:px|rem|em|%|vh|vw))$/i';
        $offsetRx = '/^(?:auto|-?[0-9.]+(?:px|rem|em|%|vh|vw))$/i';

        $map = [
            'padding' => ['css' => 'padding', 'rx' => $spacingRx],
            'padding_top' => ['css' => 'padding-top', 'rx' => $spacingRx],
            'padding_right' => ['css' => 'padding-right', 'rx' => $spacingRx],
            'padding_bottom' => ['css' => 'padding-bottom', 'rx' => $spacingRx],
            'padding_left' => ['css' => 'padding-left', 'rx' => $spacingRx],
            'margin' => ['css' => 'margin', 'rx' => $spacingRx],
            'margin_top' => ['css' => 'margin-top', 'rx' => $offsetRx],
            'margin_right' => ['css' => 'margin-right', 'rx' => $offsetRx],
            'margin_bottom' => ['css' => 'margin-bottom', 'rx' => $offsetRx],
            'margin_left' => ['css' => 'margin-left', 'rx' => $offsetRx],
            'gap' => ['css' => 'gap', 'rx' => $spacingRx],
            'width' => ['css' => 'width', 'rx' => $sizeRx],
            'height' => ['css' => 'height', 'rx' => $sizeRx],
            'min_width' => ['css' => 'min-width', 'rx' => $sizeRx],
            'min_height' => ['css' => 'min-height', 'rx' => $sizeRx],
            'max_height' => ['css' => 'max-height', 'rx' => $sizeRx],
            'aspect_ratio' => ['css' => 'aspect-ratio', 'rx' => '/^(?:auto|\d{1,2}\s*\/\s*\d{1,2})$/i'],
            'font_size' => ['css' => 'font-size', 'rx' => '/^[0-9.]+(?:rem|px|em|%)$/i'],
            'font_weight' => ['css' => 'font-weight', 'rx' => '/^(?:[1-9]00|normal|bold)$/i'],
            'line_height' => ['css' => 'line-height', 'rx' => '/^[0-9.]+(?:rem|px|em|%)?$/i'],
            'letter_spacing' => ['css' => 'letter-spacing', 'rx' => '/^-?[0-9.]+(?:rem|px|em)$/i'],
            'font_family' => ['css' => 'font-family', 'rx' => '/^(?:var\(--cms-font-[a-z0-9-]+\)|system-ui|sans-serif|serif|monospace|inherit)$/i'],
            'border_radius' => ['css' => 'border-radius', 'rx' => $spacingRx],
            'border_width' => ['css' => 'border-width', 'rx' => $spacingRx],
            'border_color' => ['css' => 'border-color', 'rx' => $colorRx],
            'background' => ['css' => 'background-color', 'rx' => $colorRx],
            'bg_color' => ['css' => 'background-color', 'rx' => $colorRx],
            'color' => ['css' => 'color', 'rx' => $colorRx],
            'text_color' => ['css' => 'color', 'rx' => $colorRx],
            'top' => ['css' => 'top', 'rx' => $offsetRx],
            'right' => ['css' => 'right', 'rx' => $offsetRx],
            'bottom' => ['css' => 'bottom', 'rx' => $offsetRx],
            'left' => ['css' => 'left', 'rx' => $offsetRx],
            'z_index' => ['css' => 'z-index', 'rx' => '/^-?[0-9]{1,4}$/'],
            'opacity' => ['css' => 'opacity', 'rx' => '/^(?:0(?:\.[0-9]+)?|1(?:\.0+)?)$/'],
            'transition' => ['css' => 'transition', 'rx' => '/^all\s+[0-9]{1,4}ms\s+ease$/i'],
        ];

        foreach ($map as $key => $spec) {
            if (isset($props[$key]) && $isSafe($props[$key])) {
                $val = trim((string) $props[$key]);
                if (preg_match($spec['rx'], $val)) {
                    $rules[] = $spec['css'].': '.$val;
                }
            }
        }

        $enums = [
            'alignment' => ['css' => 'text-align', 'vals' => ['left', 'center', 'right', 'justify']],
            'border_style' => ['css' => 'border-style', 'vals' => ['none', 'solid', 'dashed', 'dotted']],
            'display' => ['css' => 'display', 'vals' => ['block', 'flex', 'grid', 'inline-flex', 'inline-grid', 'none']],
            'flex_direction' => ['css' => 'flex-direction', 'vals' => ['row', 'row-reverse', 'column', 'column-reverse']],
            'flex_wrap' => ['css' => 'flex-wrap', 'vals' => ['nowrap', 'wrap', 'wrap-reverse']],
            'justify_content' => ['css' => 'justify-content', 'vals' => ['flex-start', 'center', 'flex-end', 'space-between', 'space-around', 'space-evenly']],
            'align_items' => ['css' => 'align-items', 'vals' => ['stretch', 'flex-start', 'center', 'flex-end', 'baseline']],
            'position' => ['css' => 'position', 'vals' => ['static', 'relative', 'absolute', 'sticky']],
            'overflow' => ['css' => 'overflow', 'vals' => ['visible', 'hidden', 'auto', 'scroll']],
            'object_fit' => ['css' => 'object-fit', 'vals' => ['cover', 'contain', 'fill', 'none']],
            'bg_size' => ['css' => 'background-size', 'vals' => ['auto', 'cover', 'contain']],
            'bg_repeat' => ['css' => 'background-repeat', 'vals' => ['no-repeat', 'repeat', 'repeat-x', 'repeat-y']],
        ];

        foreach ($enums as $key => $spec) {
            if (isset($props[$key]) && is_string($props[$key]) && in_array($props[$key], $spec['vals'], true)) {
                $rules[] = $spec['css'].': '.$props[$key];
            }
        }

        if (isset($props['max_width']) && is_string($props['max_width']) && isset(self::MAX_WIDTHS[$props['max_width']])) {
            $rules[] = 'max-width: '.self::MAX_WIDTHS[$props['max_width']];
            $rules[] = 'margin-inline: auto';
        }

        if (isset($props['box_shadow']) && is_string($props['box_shadow']) && isset(self::SHADOW_PRESETS[$props['box_shadow']])) {
            $rules[] = 'box-shadow: '.self::SHADOW_PRESETS[$props['box_shadow']];
        }

        if (isset($props['grid_columns']) && $isSafe($props['grid_columns'])) {
            $gc = trim((string) $props['grid_columns']);
            if (preg_match('/^(?:repeat\(\d{1,2},\s*minmax\(0,\s*1fr\)\)|[0-9.]+fr(?:\s+[0-9.]+fr){0,5}|1fr)$/i', $gc)) {
                $rules[] = 'grid-template-columns: '.$gc;
            }
        }

        if (isset($props['transform']) && $isSafe($props['transform'])) {
            $tr = trim((string) $props['transform']);
            if (preg_match('/^(?:translate[XY]?\(-?[0-9.]+(?:px|rem|%)\)|scale\([0-9.]+\))(?:\s+(?:translate[XY]?\(-?[0-9.]+(?:px|rem|%)\)|scale\([0-9.]+\)))*$/i', $tr)) {
                $rules[] = 'transform: '.$tr;
            }
        }

        return implode('; ', $rules);
    }

    /**
     * Normalize legacy flat or partial style arrays into canonical {base, tablet, mobile}.{normal, hover, focus, active}.
     *
     * @param  array<string, mixed>  $style
     * @return array<string, array<string, array<string, mixed>>>
     */
    public static function normalizeStyleSchema(array $style): array
    {
        $canonical = [
            'base' => ['normal' => [], 'hover' => [], 'focus' => [], 'active' => []],
            'tablet' => ['normal' => [], 'hover' => [], 'focus' => [], 'active' => []],
            'mobile' => ['normal' => [], 'hover' => [], 'focus' => [], 'active' => []],
        ];

        $hasBreakpoints = isset($style['base']) || isset($style['tablet']) || isset($style['mobile']);
        if (! $hasBreakpoints) {
            $canonical['base']['normal'] = $style;
            if (is_array($style['hover'] ?? null)) {
                $canonical['base']['hover'] = $style['hover'];
            }
            if (is_array($style['states'] ?? null)) {
                foreach (['hover', 'focus', 'active'] as $st) {
                    if (is_array($style['states'][$st] ?? null)) {
                        $canonical['base'][$st] = array_merge($canonical['base'][$st], $style['states'][$st]);
                    }
                }
            }

            return $canonical;
        }

        foreach (['base', 'tablet', 'mobile'] as $bp) {
            $bpData = is_array($style[$bp] ?? null) ? $style[$bp] : [];
            if (isset($bpData['normal']) || isset($bpData['hover']) || isset($bpData['focus']) || isset($bpData['active'])) {
                foreach (['normal', 'hover', 'focus', 'active'] as $st) {
                    if (is_array($bpData[$st] ?? null)) {
                        $canonical[$bp][$st] = $bpData[$st];
                    }
                }
            } else {
                $canonical[$bp]['normal'] = $bpData;
            }
        }

        if (is_array($style['hover'] ?? null)) {
            $canonical['base']['hover'] = array_merge($canonical['base']['hover'], $style['hover']);
        }
        if (is_array($style['states'] ?? null)) {
            foreach (['hover', 'focus', 'active'] as $st) {
                if (is_array($style['states'][$st] ?? null)) {
                    $canonical['base'][$st] = array_merge($canonical['base'][$st], $style['states'][$st]);
                }
            }
        }

        return $canonical;
    }

    /**
     * Compile responsive CSS (base, tablet <=1024px, mobile <=640px, and normal/hover/focus/active) for a single CSS selector.
     *
     * @param  array<string, mixed>  $style
     */
    public static function compileSelectorCss(string $selector, array $style): string
    {
        if (! preg_match('/^\.[a-z][a-z0-9_-]*$/i', $selector)) {
            return '';
        }

        $normalized = self::normalizeStyleSchema($style);
        $chunks = [];

        $emitStates = static function (string $sel, array $states): array {
            $out = [];
            $normalDecl = self::compileDeclarations($states['normal'] ?? []);
            if ($normalDecl !== '') {
                $out[] = "{$sel} { {$normalDecl}; }";
            }
            foreach (['hover', 'focus', 'active'] as $st) {
                $stDecl = self::compileDeclarations($states[$st] ?? []);
                if ($stDecl !== '') {
                    $out[] = "{$sel}:{$st} { {$stDecl}; }";
                }
            }

            return $out;
        };

        foreach ($emitStates($selector, $normalized['base']) as $rule) {
            $chunks[] = $rule;
        }

        $tabletRules = $emitStates($selector, $normalized['tablet']);
        if ($tabletRules !== []) {
            $chunks[] = "@media (max-width: 1024px) {\n".implode("\n", $tabletRules)."\n}";
        }

        $mobileRules = $emitStates($selector, $normalized['mobile']);
        if ($mobileRules !== []) {
            $chunks[] = "@media (max-width: 640px) {\n".implode("\n", $mobileRules)."\n}";
        }

        return implode("\n", $chunks);
    }

    /**
     * Compile layered CSS for GlobalClasses (@layer cms-global) and per-block overrides (@layer cms-blocks).
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @param  iterable<int, \App\PageBuilder\Models\GlobalClass>  $globalClasses
     */
    public static function compilePageCss(array $blocks, iterable $globalClasses = []): string
    {
        $globalRules = [];
        foreach ($globalClasses as $gc) {
            if (! is_string($gc->slug) || ! preg_match('/^[a-z][a-z0-9-]*$/i', $gc->slug)) {
                continue;
            }
            $css = self::compileSelectorCss('.cms-cls-'.$gc->slug, is_array($gc->styles) ? $gc->styles : []);
            if ($css !== '') {
                $globalRules[] = $css;
            }
        }

        $blockRules = [];
        $collectBlockRules = function (array $items) use (&$collectBlockRules, &$blockRules): void {
            foreach ($items as $index => $block) {
                if (! is_array($block)) {
                    continue;
                }
                $blockId = is_string($block['id'] ?? null) && $block['id'] !== '' ? $block['id'] : 'block-'.$index;
                $safeId = preg_replace('/[^a-z0-9_-]/i', '', $blockId) ?: 'block-'.$index;
                $data = is_array($block['data'] ?? null) ? $block['data'] : [];
                $style = is_array($data['style'] ?? ($block['style'] ?? null)) ? ($data['style'] ?? $block['style']) : [];
                $css = self::compileSelectorCss('.cms-blk-'.$safeId, $style);
                if ($css !== '') {
                    $blockRules[] = $css;
                }

                // Scoped Custom CSS (sanitized)
                $customCss = is_string($data['custom_css'] ?? ($block['custom_css'] ?? null))
                    ? (string) ($data['custom_css'] ?? $block['custom_css'])
                    : '';
                if (trim($customCss) !== '') {
                    $scoped = self::sanitizeScopedCustomCss($customCss, $safeId);
                    if ($scoped !== '') {
                        $blockRules[] = $scoped;
                    }
                }

                // Interactions (reduced-motion safe)
                $interactions = is_array($data['interactions'] ?? ($block['interactions'] ?? null))
                    ? ($data['interactions'] ?? $block['interactions'])
                    : [];
                $interactionCss = self::compileInteractionCss('.cms-blk-'.$safeId, $interactions);
                if ($interactionCss !== '') {
                    $blockRules[] = $interactionCss;
                }

                if (is_array($data['blocks'] ?? null) && $data['blocks'] !== []) {
                    $collectBlockRules($data['blocks']);
                }
            }
        };

        $collectBlockRules($blocks);

        if ($globalRules === [] && $blockRules === []) {
            return '';
        }

        $out = ["@layer cms-global, cms-blocks;"];
        if ($globalRules !== []) {
            $out[] = "@layer cms-global {\n".implode("\n", $globalRules)."\n}";
        }
        if ($blockRules !== []) {
            $out[] = "@layer cms-blocks {\n".implode("\n", $blockRules)."\n}";
        }

        return implode("\n", $out);
    }

    /**
     * Sanitize and scope custom CSS to a specific block UID, rejecting @import, javascript:, expression(, and </style>.
     */
    public static function sanitizeScopedCustomCss(string $rawCss, string $blockUid): string
    {
        $clean = trim($rawCss);
        if ($clean === '') {
            return '';
        }

        if (preg_match('/@import\b|javascript:|expression\s*\(|<\s*\/?\s*style/i', $clean)) {
            return '';
        }

        $safeUid = preg_replace('/[^a-z0-9_-]/i', '', $blockUid) ?: 'block';
        $prefix = '[data-block-uid="'.$safeUid.'"]';

        // If user wrote bare declarations without braces, wrap them directly.
        if (! str_contains($clean, '{')) {
            return "{$prefix} { {$clean} }";
        }

        return preg_replace('/(^|\})\s*([^{}@]+)\{/m', "$1 {$prefix} $2{", $clean) ?? '';
    }

    /**
     * Compile reduced-motion-safe entrance animation CSS for a block.
     *
     * @param  array<string, mixed>  $interactions
     */
    public static function compileInteractionCss(string $selector, array $interactions): string
    {
        $entrance = is_string($interactions['entrance'] ?? null) ? $interactions['entrance'] : 'none';
        $allowed = ['fade_in', 'fade_up', 'fade_down', 'slide_left', 'slide_right', 'scale_in'];
        if (! in_array($entrance, $allowed, true)) {
            return '';
        }

        $duration = max(100, min(2000, (int) ($interactions['duration'] ?? 500)));
        $delay = max(0, min(2000, (int) ($interactions['delay'] ?? 0)));
        $disableMobile = (bool) ($interactions['disable_mobile'] ?? false);

        $animName = match ($entrance) {
            'fade_up' => 'cmsFadeUp',
            default => 'cmsFadeIn',
        };

        $rule = "{$selector} { animation: {$animName} {$duration}ms ease {$delay}ms both; }";
        if ($disableMobile) {
            $rule .= "\n@media (max-width: 640px) { {$selector} { animation: none !important; } }";
        }

        return "@media (prefers-reduced-motion: no-preference) {\n{$rule}\n}";
    }

    /**
     * Reusable Elementor-style per-block layout, surface, visibility, and motion controls.
     */
    public static function section(): Section
    {
        return Section::make('Style & Motion')
            ->columns(3)
            ->collapsed()
            ->schema([
                Select::make('style.padding')
                    ->label('Padding')
                    ->options([
                        '0' => 'None',
                        '1rem' => 'Small (1rem)',
                        '2rem' => 'Medium (2rem)',
                        '3.5rem' => 'Large (3.5rem)',
                    ])
                    ->default('2rem'),
                Select::make('style.margin')
                    ->label('Vertical Margin')
                    ->options([
                        '0' => 'None',
                        '1rem 0' => 'Small',
                        '2rem 0' => 'Medium',
                        '3rem 0' => 'Large',
                    ])
                    ->default('0'),
                Select::make('style.alignment')
                    ->label('Text Alignment')
                    ->options([
                        'left' => 'Left',
                        'center' => 'Center',
                        'right' => 'Right',
                    ])
                    ->default('left'),
                Select::make('style.max_width')
                    ->label('Max Width')
                    ->options([
                        'narrow' => 'Narrow (42rem)',
                        'default' => 'Default (64rem)',
                        'wide' => 'Wide (80rem)',
                        'full' => 'Full (100%)',
                    ])
                    ->default('full'),
                ColorPicker::make('style.background')
                    ->label('Background Color'),
                ColorPicker::make('style.text_color')
                    ->label('Text Color'),
                Select::make('style.border_radius')
                    ->label('Border Radius')
                    ->options([
                        '0' => 'Square (0)',
                        '0.375rem' => 'Small (6px)',
                        '0.75rem' => 'Medium (12px)',
                        '1.25rem' => 'Large (20px)',
                    ])
                    ->default('0.375rem'),
                Select::make('motion')
                    ->label('Entrance Motion')
                    ->options([
                        'none' => 'None',
                        'fade_up' => 'Fade Up',
                        'fade_in' => 'Fade In',
                    ])
                    ->default('none'),
                Toggle::make('style.hide_on_mobile')
                    ->label('Hide on Mobile')
                    ->default(false),
                Toggle::make('style.hide_on_desktop')
                    ->label('Hide on Desktop')
                    ->default(false),
            ]);
    }

    /**
     * Build a safe inline CSS style string from a block's style array.
     *
     * @param  array<string, mixed>  $style
     */
    public static function toInlineCss(array $style): string
    {
        $rules = [];

        if (! empty($style['padding']) && is_string($style['padding']) && preg_match('/^[0-9.]+(?:rem|px|em|%)?(?:\s+[0-9.]+(?:rem|px|em|%)?){0,3}$/i', trim($style['padding']))) {
            $rules[] = 'padding: '.trim($style['padding']);
        }

        if (! empty($style['margin']) && is_string($style['margin']) && preg_match('/^[0-9.]+(?:rem|px|em|%)?(?:\s+[0-9.]+(?:rem|px|em|%)?){0,3}$/i', trim($style['margin']))) {
            $rules[] = 'margin: '.trim($style['margin']);
        }

        if (! empty($style['alignment']) && in_array($style['alignment'], ['left', 'center', 'right'], true)) {
            $rules[] = 'text-align: '.$style['alignment'];
        }

        if (! empty($style['background']) && is_string($style['background']) && preg_match('/^#[0-9a-f]{3,8}$/i', trim($style['background']))) {
            $rules[] = 'background-color: '.trim($style['background']);
        }

        if (! empty($style['text_color']) && is_string($style['text_color']) && preg_match('/^#[0-9a-f]{3,8}$/i', trim($style['text_color']))) {
            $rules[] = 'color: '.trim($style['text_color']);
        }

        if (! empty($style['border_radius']) && is_string($style['border_radius']) && preg_match('/^[0-9.]+(?:rem|px|em|%)?$/i', trim($style['border_radius']))) {
            $rules[] = 'border-radius: '.trim($style['border_radius']);
        }

        if (! empty($style['max_width']) && is_string($style['max_width']) && isset(self::MAX_WIDTHS[$style['max_width']])) {
            $rules[] = 'max-width: '.self::MAX_WIDTHS[$style['max_width']];
            if ($style['max_width'] !== 'full') {
                $rules[] = 'margin-left: auto';
                $rules[] = 'margin-right: auto';
            }
        }

        return implode('; ', $rules);
    }

    /**
     * Return safe wrapper utility classes for responsive visibility and width tokens.
     *
     * @param  array<string, mixed>  $style
     * @return array<int, string>
     */
    public static function toWrapperClasses(array $style): array
    {
        $classes = [];

        if (! empty($style['max_width']) && is_string($style['max_width']) && isset(self::MAX_WIDTHS[$style['max_width']])) {
            $classes[] = 'cms-max-w-'.$style['max_width'];
        }

        if (! empty($style['hide_on_mobile'])) {
            $classes[] = 'cms-hide-mobile';
        }

        if (! empty($style['hide_on_desktop'])) {
            $classes[] = 'cms-hide-desktop';
        }

        return $classes;
    }
}
