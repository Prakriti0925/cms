<?php

namespace App\PageBuilder;

use App\PageBuilder\Models\GlobalClass;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class BlockStyleHelper
{
    public const BREAKPOINT_TABLET_MAX = 1024;

    public const BREAKPOINT_MOBILE_MAX = 767;

    /** @var array<int, string> */
    public const PSEUDO_STATES = ['hover', 'focus', 'focus-visible', 'active'];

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

        $spacingRx = '/^(?:var\(--cms-(?:space|radius)-[a-z0-9-]+\)|-?[0-9.]+(?:rem|px|em|%|vh|vw)?(?:\s+-?[0-9.]+(?:rem|px|em|%|vh|vw)?){0,3})$/i';
        $colorRx = '/^(?:#[0-9a-f]{3,8}|rgba?\(\s*[0-9.,%\s]+\)|var\(--cms-[a-z0-9-]+\)|transparent|inherit)$/i';

        $lenAtom = '[0-9.]+(?:px|rem|em|%|vh|vw)';
        $sizeRx = '/^(?:auto|fit-content(?:\(\s*' . $lenAtom . '\s*\))?|min-content|max-content|none|clamp\(\s*' . $lenAtom . '\s*,\s*' . $lenAtom . '\s*,\s*' . $lenAtom . '\s*\)|' . $lenAtom . ')$/i';
        $offsetRx = '/^(?:auto|var\(--cms-space-[a-z0-9-]+\)|-?[0-9.]+(?:px|rem|em|%|vh|vw))$/i';
        $unitLengthRx = '/^(?:var\(--cms-(?:space|radius)-[a-z0-9-]+\)|-?[0-9.]+(?:px|rem|em|%|vh|vw))$/i';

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
            'column_gap' => ['css' => 'column-gap', 'rx' => $unitLengthRx],
            'row_gap' => ['css' => 'row-gap', 'rx' => $unitLengthRx],
            'order' => ['css' => 'order', 'rx' => '/^-?[0-9]{1,3}$/'],
            'flex_grow' => ['css' => 'flex-grow', 'rx' => '/^[0-9]+(?:\.[0-9]+)?$/'],
            'flex_shrink' => ['css' => 'flex-shrink', 'rx' => '/^[0-9]+(?:\.[0-9]+)?$/'],
            'flex_basis' => ['css' => 'flex-basis', 'rx' => $sizeRx],
            'width' => ['css' => 'width', 'rx' => $sizeRx],
            'height' => ['css' => 'height', 'rx' => $sizeRx],
            'min_width' => ['css' => 'min-width', 'rx' => $sizeRx],
            'min_height' => ['css' => 'min-height', 'rx' => $sizeRx],
            'max_height' => ['css' => 'max-height', 'rx' => $sizeRx],
            'aspect_ratio' => ['css' => 'aspect-ratio', 'rx' => '/^(?:auto|\d{1,2}\s*\/\s*\d{1,2})$/i'],
            'font_size' => ['css' => 'font-size', 'rx' => '/^(?:var\(--cms-[a-z0-9-]+\)|[0-9.]+(?:rem|px|em|%|vw)|clamp\(\s*[0-9.]+(?:rem|px|em|%|vw)\s*,\s*[0-9.]+(?:rem|px|em|%|vw)(?:\s*[+-]\s*[0-9.]+(?:rem|px|em|%|vw))?\s*,\s*[0-9.]+(?:rem|px|em|%|vw)\s*\))$/i'],
            'font_weight' => ['css' => 'font-weight', 'rx' => '/^(?:[1-9]00|normal|bold)$/i'],
            'line_height' => ['css' => 'line-height', 'rx' => '/^[0-9.]+(?:rem|px|em|%)?$/i'],
            'letter_spacing' => ['css' => 'letter-spacing', 'rx' => '/^-?[0-9.]+(?:rem|px|em)$/i'],
            'word_spacing' => ['css' => 'word-spacing', 'rx' => '/^-?[0-9.]+(?:rem|px|em)$/i'],
            'font_family' => ['css' => 'font-family', 'rx' => '/^(?:var\(--cms-font-[a-z0-9-]+\)|system-ui|sans-serif|serif|monospace|inherit)$/i'],
            'text_decoration_color' => ['css' => 'text-decoration-color', 'rx' => $colorRx],
            'text_decoration_thickness' => ['css' => 'text-decoration-thickness', 'rx' => '/^(?:auto|from-font|[0-9.]+(?:px|rem|em|%))$/i'],
            'text_underline_offset' => ['css' => 'text-underline-offset', 'rx' => $offsetRx],
            'text_indent' => ['css' => 'text-indent', 'rx' => $offsetRx],
            'border_radius' => ['css' => 'border-radius', 'rx' => $spacingRx],
            'border_top_left_radius' => ['css' => 'border-top-left-radius', 'rx' => $unitLengthRx],
            'border_top_right_radius' => ['css' => 'border-top-right-radius', 'rx' => $unitLengthRx],
            'border_bottom_right_radius' => ['css' => 'border-bottom-right-radius', 'rx' => $unitLengthRx],
            'border_bottom_left_radius' => ['css' => 'border-bottom-left-radius', 'rx' => $unitLengthRx],
            'border_width' => ['css' => 'border-width', 'rx' => $spacingRx],
            'border_color' => ['css' => 'border-color', 'rx' => $colorRx],
            'outline_width' => ['css' => 'outline-width', 'rx' => $unitLengthRx],
            'outline_color' => ['css' => 'outline-color', 'rx' => $colorRx],
            'outline_offset' => ['css' => 'outline-offset', 'rx' => $offsetRx],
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
            'container_type' => ['css' => 'container-type', 'rx' => '/^(?:normal|size|inline-size)$/i'],
            'container_name' => ['css' => 'container-name', 'rx' => '/^[a-z][a-z0-9-]{0,31}$/i'],
            'object_position' => ['css' => 'object-position', 'rx' => '/^(?:(?:100|[1-9]?[0-9])%\s+(?:100|[1-9]?[0-9])%|(?:left|center|right)\s+(?:top|center|bottom)|center)$/i'],
            'grid_column' => ['css' => 'grid-column', 'rx' => '/^(?:auto|span\s+[1-6]|[1-7](?:\s*\/\s*(?:span\s+[1-6]|[1-7]|-1))?)$/i'],
            'grid_row' => ['css' => 'grid-row', 'rx' => '/^(?:auto|span\s+[1-6]|[1-7](?:\s*\/\s*(?:span\s+[1-6]|[1-7]|-1))?)$/i'],
            'grid_area' => ['css' => 'grid-area', 'rx' => '/^[a-z][a-z0-9_-]{0,31}$/i'],
            'place_items' => ['css' => 'place-items', 'rx' => '/^(?:stretch|start|center|end)(?:\s+(?:stretch|start|center|end))?$/i'],
            'place_content' => ['css' => 'place-content', 'rx' => '/^(?:stretch|start|center|end|space-between|space-around|space-evenly)(?:\s+(?:stretch|start|center|end|space-between|space-around|space-evenly))?$/i'],
            'place_self' => ['css' => 'place-self', 'rx' => '/^(?:auto|stretch|start|center|end)(?:\s+(?:auto|stretch|start|center|end))?$/i'],
            'transition' => ['css' => 'transition', 'rx' => '/^(?:all|opacity|transform|color|background-color)\s+[0-9]{1,4}ms\s+(?:ease|ease-in|ease-out|ease-in-out|linear)$/i'],
            'animation_duration' => ['css' => 'animation-duration', 'rx' => '/^(?:[0-9]{1,5}ms|[0-9]+(?:\.[0-9]+)?s)$/i'],
            'animation_delay' => ['css' => 'animation-delay', 'rx' => '/^(?:[0-9]{1,5}ms|[0-9]+(?:\.[0-9]+)?s)$/i'],
            'animation_iteration_count' => ['css' => 'animation-iteration-count', 'rx' => '/^(?:infinite|[1-9][0-9]?)$/i'],
            'animation_timing_function' => ['css' => 'animation-timing-function', 'rx' => '/^(?:ease|ease-in|ease-out|ease-in-out|linear|cubic-bezier\(\s*[0-9.]+\s*,\s*-?[0-9.]+\s*,\s*[0-9.]+\s*,\s*-?[0-9.]+\s*\))$/i'],
        ];

        foreach ($map as $key => $spec) {
            if (isset($props[$key]) && $isSafe($props[$key])) {
                $val = trim((string) $props[$key]);
                if (preg_match($spec['rx'], $val)) {
                    $rules[$spec['css']] = $spec['css'].': '.$val;
                }
            }
        }

        $enums = [
            'alignment' => ['css' => 'text-align', 'vals' => ['left', 'center', 'right', 'justify']],
            'text_transform' => ['css' => 'text-transform', 'vals' => ['none', 'uppercase', 'lowercase', 'capitalize']],
            'text_decoration' => ['css' => 'text-decoration', 'vals' => ['none', 'underline', 'line-through', 'overline']],
            'white_space' => ['css' => 'white-space', 'vals' => ['normal', 'nowrap', 'pre-wrap']],
            'text_wrap' => ['css' => 'text-wrap', 'vals' => ['balance', 'pretty', 'wrap', 'nowrap']],
            'font_style' => ['css' => 'font-style', 'vals' => ['normal', 'italic', 'oblique']],
            'font_stretch' => ['css' => 'font-stretch', 'vals' => ['normal', 'condensed', 'semi-condensed', 'expanded', 'semi-expanded', '75%', '87.5%', '100%', '112.5%', '125%']],
            'font_optical_sizing' => ['css' => 'font-optical-sizing', 'vals' => ['auto', 'none']],
            'word_break' => ['css' => 'word-break', 'vals' => ['normal', 'break-all', 'keep-all', 'break-word']],
            'overflow_wrap' => ['css' => 'overflow-wrap', 'vals' => ['normal', 'break-word', 'anywhere']],
            'text_overflow' => ['css' => 'text-overflow', 'vals' => ['clip', 'ellipsis']],
            'vertical_align' => ['css' => 'vertical-align', 'vals' => ['baseline', 'top', 'middle', 'bottom', 'text-top', 'text-bottom', 'sub', 'super']],
            'box_sizing' => ['css' => 'box-sizing', 'vals' => ['border-box', 'content-box']],
            'border_style' => ['css' => 'border-style', 'vals' => ['none', 'solid', 'dashed', 'dotted']],
            'outline_style' => ['css' => 'outline-style', 'vals' => ['none', 'solid', 'dashed', 'dotted', 'double']],
            'mix_blend_mode' => ['css' => 'mix-blend-mode', 'vals' => ['normal', 'multiply', 'screen', 'overlay', 'darken', 'lighten', 'color-dodge', 'color-burn', 'hard-light', 'soft-light', 'difference', 'exclusion', 'luminosity']],
            'background_blend_mode' => ['css' => 'background-blend-mode', 'vals' => ['normal', 'multiply', 'screen', 'overlay', 'darken', 'lighten', 'color-dodge', 'color-burn', 'difference', 'luminosity']],
            'background_origin' => ['css' => 'background-origin', 'vals' => ['border-box', 'padding-box', 'content-box']],
            'display' => ['css' => 'display', 'vals' => ['block', 'inline-block', 'flex', 'grid', 'inline-flex', 'inline-grid', 'none']],
            'flex_direction' => ['css' => 'flex-direction', 'vals' => ['row', 'row-reverse', 'column', 'column-reverse']],
            'flex_wrap' => ['css' => 'flex-wrap', 'vals' => ['nowrap', 'wrap', 'wrap-reverse']],
            'justify_content' => ['css' => 'justify-content', 'vals' => ['flex-start', 'center', 'flex-end', 'space-between', 'space-around', 'space-evenly']],
            'align_items' => ['css' => 'align-items', 'vals' => ['stretch', 'flex-start', 'center', 'flex-end', 'baseline']],
            'align_self' => ['css' => 'align-self', 'vals' => ['auto', 'flex-start', 'center', 'flex-end', 'stretch', 'baseline']],
            'align_content' => ['css' => 'align-content', 'vals' => ['stretch', 'flex-start', 'center', 'flex-end', 'space-between', 'space-around']],
            'grid_auto_flow' => ['css' => 'grid-auto-flow', 'vals' => ['row', 'column', 'dense', 'row dense', 'column dense']],
            'justify_items' => ['css' => 'justify-items', 'vals' => ['stretch', 'start', 'center', 'end']],
            'position' => ['css' => 'position', 'vals' => ['static', 'relative', 'absolute', 'fixed', 'sticky']],
            'overflow' => ['css' => 'overflow', 'vals' => ['visible', 'hidden', 'auto', 'scroll']],
            'object_fit' => ['css' => 'object-fit', 'vals' => ['cover', 'contain', 'fill', 'none']],
            'bg_size' => ['css' => 'background-size', 'vals' => ['auto', 'cover', 'contain']],
            'bg_repeat' => ['css' => 'background-repeat', 'vals' => ['no-repeat', 'repeat', 'repeat-x', 'repeat-y']],
            'bg_position' => ['css' => 'background-position', 'vals' => ['center', 'top', 'bottom', 'left', 'right', 'top left', 'top right', 'bottom left', 'bottom right']],
            'bg_attachment' => ['css' => 'background-attachment', 'vals' => ['scroll', 'fixed', 'local']],
            'visibility' => ['css' => 'visibility', 'vals' => ['visible', 'hidden']],
            'cursor' => ['css' => 'cursor', 'vals' => ['auto', 'default', 'pointer', 'not-allowed', 'grab']],
            'pointer_events' => ['css' => 'pointer-events', 'vals' => ['auto', 'none']],
            'animation_name' => ['css' => 'animation-name', 'vals' => ['none', 'cms-fade-in', 'cms-fade-out', 'cms-slide-up', 'cms-slide-down', 'cms-slide-left', 'cms-slide-right', 'cms-zoom-in', 'cms-zoom-out', 'cms-rotate', 'cms-bounce', 'cms-pulse']],
            'animation_direction' => ['css' => 'animation-direction', 'vals' => ['normal', 'reverse', 'alternate', 'alternate-reverse']],
            'animation_fill_mode' => ['css' => 'animation-fill-mode', 'vals' => ['none', 'forwards', 'backwards', 'both']],
            'animation_play_state' => ['css' => 'animation-play-state', 'vals' => ['running', 'paused']],
        ];

        foreach ($enums as $key => $spec) {
            if (isset($props[$key]) && is_string($props[$key]) && in_array($props[$key], $spec['vals'], true)) {
                $rules[$spec['css']] = $spec['css'].': '.$props[$key];
            }
        }

        if (isset($props['max_width']) && is_string($props['max_width'])) {
            $mw = trim($props['max_width']);
            if (isset(self::MAX_WIDTHS[$mw])) {
                $rules['max-width'] = 'max-width: '.self::MAX_WIDTHS[$mw];
                $rules['margin-inline'] = 'margin-inline: auto';
            } elseif ($isSafe($mw) && preg_match($sizeRx, $mw)) {
                $rules['max-width'] = 'max-width: '.$mw;
            }
        }

        if (isset($props['box_shadow']) && is_string($props['box_shadow'])) {
            $bs = trim($props['box_shadow']);
            $singleShadowRx = '/^(?:inset\s+)?-?[0-9.]+(?:px|rem)\s+-?[0-9.]+(?:px|rem)(?:\s+[0-9.]+(?:px|rem)){0,2}\s+(?:#[0-9a-f]{3,8}|rgba?\(\s*[0-9.,%\s]+\))$/i';
            if (isset(self::SHADOW_PRESETS[$bs])) {
                $rules['box-shadow'] = 'box-shadow: '.self::SHADOW_PRESETS[$bs];
            } elseif (preg_match('/^var\(--cms-shadow-[a-z0-9-]+\)$/i', $bs)) {
                $rules['box-shadow'] = 'box-shadow: '.$bs;
            } elseif ($isSafe($bs)) {
                $layers = preg_split('/\s*,\s*(?![^()]*\))/', $bs) ?: [];
                $validLayers = [];
                foreach (array_slice($layers, 0, 5) as $layer) {
                    $layer = trim($layer);
                    if ($layer !== '' && preg_match($singleShadowRx, $layer)) {
                        $validLayers[] = $layer;
                    } else {
                        $validLayers = [];
                        break;
                    }
                }
                if ($validLayers !== []) {
                    $rules['box-shadow'] = 'box-shadow: '.implode(', ', $validLayers);
                }
            }
        }

        if (isset($props['text_shadow']) && $isSafe($props['text_shadow'])) {
            $ts = trim((string) $props['text_shadow']);
            $singleTsRx = '/^-?[0-9.]+(?:px|rem)\s+-?[0-9.]+(?:px|rem)(?:\s+[0-9.]+(?:px|rem))?\s+(?:#[0-9a-f]{3,8}|rgba?\(\s*[0-9.,%\s]+\))$/i';
            if ($ts === 'none') {
                $rules['text-shadow'] = 'text-shadow: none';
            } else {
                $tsLayers = preg_split('/\s*,\s*(?![^()]*\))/', $ts) ?: [];
                $validTs = [];
                foreach (array_slice($tsLayers, 0, 5) as $tl) {
                    $tl = trim($tl);
                    if ($tl !== '' && preg_match($singleTsRx, $tl)) {
                        $validTs[] = $tl;
                    } else {
                        $validTs = [];
                        break;
                    }
                }
                if ($validTs !== []) {
                    $rules['text-shadow'] = 'text-shadow: '.implode(', ', $validTs);
                }
            }
        }

        $filterFnRx = '(?:blur\([0-9.]+(?:px|rem)\)|(?:brightness|contrast|grayscale|invert|saturate|sepia|opacity)\([0-9.]+%?\)|hue-rotate\(-?[0-9.]+deg\))';
        if (isset($props['filter']) && $isSafe($props['filter'])) {
            $flt = trim((string) $props['filter']);
            if ($flt === 'none' || preg_match('/^'.$filterFnRx.'(?:\s+'.$filterFnRx.'){0,8}$/i', $flt)) {
                $rules['filter'] = 'filter: '.$flt;
            }
        }

        if (isset($props['backdrop_filter']) && $isSafe($props['backdrop_filter'])) {
            $bf = trim((string) $props['backdrop_filter']);
            if ($bf === 'none' || preg_match('/^'.$filterFnRx.'(?:\s+'.$filterFnRx.'){0,5}$/i', $bf)) {
                $rules['-webkit-backdrop-filter'] = '-webkit-backdrop-filter: '.$bf;
                $rules['backdrop-filter'] = 'backdrop-filter: '.$bf;
            }
        }

        if (isset($props['clip_path']) && $isSafe($props['clip_path'])) {
            $cp = trim((string) $props['clip_path']);
            if (
                $cp === 'none'
                || preg_match('/^(?:circle\([0-9.]+%(?:\s+at\s+[0-9.]+%\s+[0-9.]+%)?\)|ellipse\([0-9.]+%\s+[0-9.]+%(?:\s+at\s+[0-9.]+%\s+[0-9.]+%)?\)|inset\([0-9.]+(?:%|px)(?:\s+[0-9.]+(?:%|px)){0,3}(?:\s+round\s+[0-9.]+(?:%|px))?\)|polygon\([0-9.%\s,]+\))$/i', $cp)
            ) {
                $rules['clip-path'] = 'clip-path: '.$cp;
            }
        }

        if (isset($props['background_clip']) && is_string($props['background_clip'])) {
            $bc = trim($props['background_clip']);
            if (in_array($bc, ['border-box', 'padding-box', 'content-box', 'text'], true)) {
                if ($bc === 'text') {
                    $rules['-webkit-background-clip'] = '-webkit-background-clip: text';
                }
                $rules['background-clip'] = 'background-clip: '.$bc;
            }
        }

        if (isset($props['bg_gradient']) && is_string($props['bg_gradient'])) {
            $gradRaw = trim($props['bg_gradient']);
            if ($gradRaw !== '' && ! preg_match('/[;{}<>`]|expression\s*\(|javascript:/i', $gradRaw)) {
                $layerParts = preg_split('/\s*,\s*(?![^()]*\))/', $gradRaw) ?: [];
                $validBgLayers = [];
                foreach (array_slice($layerParts, 0, 6) as $part) {
                    $part = trim($part);
                    if (preg_match('/^(?:linear|radial|conic)-gradient\([0-9a-zA-Z#(),.%\s-]+\)$/i', $part)) {
                        $validBgLayers[] = $part;
                    } elseif (preg_match('/^url\(([\'"]?)(\/[a-zA-Z0-9._\/-]+)\1\)$/i', $part, $um)) {
                        $safeUrl = $um[2];
                        $validBgLayers[] = 'url("'.$safeUrl.'")';
                    } else {
                        $validBgLayers = [];
                        break;
                    }
                }
                if ($validBgLayers !== []) {
                    $rules['background-image'] = 'background-image: '.implode(', ', $validBgLayers);
                }
            }
        }

        if (isset($props['grid_columns']) && $isSafe($props['grid_columns'])) {
            $gc = trim((string) $props['grid_columns']);
            $trackAtom = '(?:auto|[0-9.]+(?:fr|px|rem|%)|minmax\((?:0|[0-9.]+(?:px|rem|%)),\s*(?:1fr|[0-9.]+fr|auto)\))';
            if (preg_match('/^(?:repeat\((?:\d{1,2}|auto-fit|auto-fill),\s*'.$trackAtom.'\)|'.$trackAtom.'(?:\s+'.$trackAtom.'){0,5})$/i', $gc)) {
                $rules['grid-template-columns'] = 'grid-template-columns: '.$gc;
            }
        }

        if (isset($props['grid_rows']) && $isSafe($props['grid_rows'])) {
            $gr = trim((string) $props['grid_rows']);
            if (preg_match('/^(?:repeat\(\d{1,2},\s*(?:auto|1fr|minmax\(0,\s*1fr\))\)|(?:auto|[0-9.]+(?:fr|px|rem))(?:\s+(?:auto|[0-9.]+(?:fr|px|rem))){0,5})$/i', $gr)) {
                $rules['grid-template-rows'] = 'grid-template-rows: '.$gr;
            }
        }

        $autoTrackAtom = '(?:auto|min-content|max-content|[0-9.]+(?:fr|px|rem|%)|minmax\((?:0|auto|min-content|max-content|[0-9.]+(?:px|rem|%)),\s*(?:auto|min-content|max-content|[0-9.]+(?:fr|px|rem|%))\))';
        foreach (['grid_auto_columns' => 'grid-auto-columns', 'grid_auto_rows' => 'grid-auto-rows'] as $gKey => $gCss) {
            if (isset($props[$gKey]) && $isSafe($props[$gKey])) {
                $gv = trim((string) $props[$gKey]);
                if (preg_match('/^'.$autoTrackAtom.'(?:\s+'.$autoTrackAtom.'){0,3}$/i', $gv)) {
                    $rules[$gCss] = $gCss.': '.$gv;
                }
            }
        }

        if (isset($props['grid_template_areas']) && $isSafe($props['grid_template_areas'])) {
            $gta = trim((string) $props['grid_template_areas']);
            if (preg_match('/^(?:"(?:[a-z][a-z0-9_-]*|\.)(?:\s+(?:[a-z][a-z0-9_-]*|\.)){0,7}"(?:\s+|$)){1,8}$/i', $gta)) {
                $rules['grid-template-areas'] = 'grid-template-areas: '.$gta;
            }
        }

        if (isset($props['transform']) && $isSafe($props['transform'])) {
            $tr = trim((string) $props['transform']);
            if (preg_match('/^(?:translate[XY]?\(-?[0-9.]+(?:px|rem|%)\)|scale\([0-9.]+\)|rotate\(-?[0-9.]+deg\))(?:\s+(?:translate[XY]?\(-?[0-9.]+(?:px|rem|%)\)|scale\([0-9.]+\)|rotate\(-?[0-9.]+deg\)))*$/i', $tr)) {
                $rules['transform'] = 'transform: '.$tr;
            }
        }

        if (isset($props['transform_origin']) && $isSafe($props['transform_origin'])) {
            $to = trim((string) $props['transform_origin']);
            if (preg_match('/^(?:(?:top|bottom|left|right|center|[0-9.]+(?:%|px|rem))(?:\s+(?:top|bottom|left|right|center|[0-9.]+(?:%|px|rem)))?)$/i', $to)) {
                $rules['transform-origin'] = 'transform-origin: '.$to;
            }
        }

        return implode('; ', array_values($rules));
    }

    /**
     * Normalize legacy flat or partial style arrays into canonical {base, tablet, mobile}.{normal, hover, focus, active}.
     *
     * @param  array<string, mixed>  $style
     * @return array<string, array<string, array<string, mixed>>>
     */
    public static function normalizeStyleSchema(array $style): array
    {
        $emptyStates = ['normal' => [], 'hover' => [], 'focus' => [], 'focus-visible' => [], 'active' => []];
        $canonical = [
            'base' => $emptyStates,
            'tablet' => $emptyStates,
            'mobile' => $emptyStates,
        ];

        $hasBreakpoints = isset($style['base']) || isset($style['tablet']) || isset($style['mobile']);
        if (! $hasBreakpoints) {
            $canonical['base']['normal'] = $style;
            if (is_array($style['hover'] ?? null)) {
                $canonical['base']['hover'] = $style['hover'];
            }
            if (is_array($style['states'] ?? null)) {
                foreach (self::PSEUDO_STATES as $st) {
                    if (is_array($style['states'][$st] ?? null)) {
                        $canonical['base'][$st] = array_merge($canonical['base'][$st], $style['states'][$st]);
                    }
                }
            }

            return $canonical;
        }

        foreach (['base', 'tablet', 'mobile'] as $bp) {
            $bpData = is_array($style[$bp] ?? null) ? $style[$bp] : [];
            if (isset($bpData['normal']) || isset($bpData['hover']) || isset($bpData['focus']) || isset($bpData['focus-visible']) || isset($bpData['active'])) {
                foreach (['normal', ...self::PSEUDO_STATES] as $st) {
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
            foreach (self::PSEUDO_STATES as $st) {
                if (is_array($style['states'][$st] ?? null)) {
                    $canonical['base'][$st] = array_merge($canonical['base'][$st], $style['states'][$st]);
                }
            }
        }

        return $canonical;
    }

    /**
     * Compile responsive CSS (base, tablet <=1024px, mobile <=767px, and normal/hover/focus/focus-visible/active) for a single CSS selector.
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
            $typographyKeys = ['font_size', 'font_weight', 'font_style', 'font_stretch', 'font_optical_sizing', 'line_height', 'letter_spacing', 'word_spacing', 'alignment', 'text_transform', 'text_decoration', 'text_decoration_color', 'text_decoration_thickness', 'text_underline_offset', 'text_indent', 'word_break', 'overflow_wrap', 'text_overflow', 'text_shadow', 'color', 'text_color'];

            $emitRule = static function (string $targetSel, array $props) use (&$out, $typographyKeys): void {
                $decl = self::compileDeclarations($props);
                if ($decl === '') {
                    return;
                }
                $out[] = "{$targetSel} { {$decl}; }";

                $typoProps = array_intersect_key($props, array_flip($typographyKeys));
                if ($typoProps !== []) {
                    $typoDecl = self::compileDeclarations($typoProps);
                    if ($typoDecl !== '') {
                        $out[] = "{$targetSel} :where(h1, h2, h3, h4, h5, h6, p) { {$typoDecl}; }";
                    }
                }
            };

            $emitRule($sel, $states['normal'] ?? []);
            foreach (self::PSEUDO_STATES as $st) {
                $emitRule("{$sel}:{$st}", $states[$st] ?? []);
            }

            return $out;
        };

        foreach ($emitStates($selector, $normalized['base']) as $rule) {
            $chunks[] = $rule;
        }

        $tabletRules = $emitStates($selector, $normalized['tablet']);
        if ($tabletRules !== []) {
            $chunks[] = '@media (max-width: '.self::BREAKPOINT_TABLET_MAX."px) {\n".implode("\n", $tabletRules)."\n}";
        }

        $mobileRules = $emitStates($selector, $normalized['mobile']);
        if ($mobileRules !== []) {
            $chunks[] = '@media (max-width: '.self::BREAKPOINT_MOBILE_MAX."px) {\n".implode("\n", $mobileRules)."\n}";
        }

        return implode("\n", $chunks);
    }

    /**
     * Compile layered CSS for GlobalClasses (@layer cms-global) and per-block overrides (@layer cms-blocks).
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @param  iterable<int, GlobalClass>  $globalClasses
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

                foreach (['columns', 'tabs', 'items', 'slides'] as $containerKey) {
                    if (is_array($data[$containerKey] ?? null)) {
                        foreach ($data[$containerKey] as $entry) {
                            if (is_array($entry['blocks'] ?? null) && $entry['blocks'] !== []) {
                                $collectBlockRules($entry['blocks']);
                            }
                        }
                    }
                }
            }
        };

        $collectBlockRules($blocks);

        if ($globalRules === [] && $blockRules === []) {
            return '';
        }

        $out = ['@layer cms-global, cms-blocks;'];
        if ($globalRules !== []) {
            $out[] = "@layer cms-global {\n".implode("\n", $globalRules)."\n}";
        }
        if ($blockRules !== []) {
            // Emit per-block rules unlayered so explicit block overrides always beat
            // both @layer cms-global and unlayered theme stylesheets without !important.
            $blocksCss = implode("\n", $blockRules);
            $out[] = $blocksCss;
            if (str_contains($blocksCss, 'animation-name: cms-')) {
                $out[] = <<<'CSS'
@keyframes cms-fade-in { from { opacity: 0; } to { opacity: 1; } }
@keyframes cms-fade-out { from { opacity: 1; } to { opacity: 0; } }
@keyframes cms-slide-up { from { opacity: 0; transform: translateY(24px); } to { opacity: 1; transform: translateY(0); } }
@keyframes cms-slide-down { from { opacity: 0; transform: translateY(-24px); } to { opacity: 1; transform: translateY(0); } }
@keyframes cms-slide-left { from { opacity: 0; transform: translateX(24px); } to { opacity: 1; transform: translateX(0); } }
@keyframes cms-slide-right { from { opacity: 0; transform: translateX(-24px); } to { opacity: 1; transform: translateX(0); } }
@keyframes cms-zoom-in { from { opacity: 0; transform: scale(0.92); } to { opacity: 1; transform: scale(1); } }
@keyframes cms-zoom-out { from { opacity: 1; transform: scale(1.08); } to { opacity: 1; transform: scale(1); } }
@keyframes cms-rotate { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
@keyframes cms-bounce { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
@keyframes cms-pulse { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.85; transform: scale(1.03); } }
@media (prefers-reduced-motion: reduce) { [class*="cms-blk-"] { animation: none !important; transition: none !important; } }
CSS;
            }
        }

        return implode("\n", $out);
    }

    /**
     * Sanitize and scope custom CSS to a specific block UID, rejecting dangerous at-rules,
     * escape sequences, unsafe URL schemes, and unbalanced braces that could escape block scope.
     */
    public static function sanitizeScopedCustomCss(string $rawCss, string $blockUid): string
    {
        $clean = trim($rawCss);
        if ($clean === '' || strlen($clean) > 16384) {
            return '';
        }

        // Reject CSS escape sequences that can obfuscate dangerous tokens (e.g. \6a avascript:).
        if (str_contains($clean, '\\')) {
            return '';
        }

        if (preg_match('/@import\b|@charset\b|javascript:|vbscript:|data\s*:|expression\s*\(|behavior\s*:|-moz-binding\s*:|<\s*\/?\s*style/i', $clean)) {
            return '';
        }

        // Verify balanced braces so a closing brace cannot escape the scoped block selector.
        $depth = 0;
        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            if ($clean[$i] === '{') {
                $depth++;
            } elseif ($clean[$i] === '}') {
                $depth--;
                if ($depth < 0) {
                    return '';
                }
            }
        }
        if ($depth !== 0) {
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
            $rule .= "\n@media (max-width: ".self::BREAKPOINT_MOBILE_MAX."px) { {$selector} { animation: none !important; } }";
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
