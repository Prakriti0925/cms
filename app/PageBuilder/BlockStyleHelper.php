<?php

namespace App\PageBuilder;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class BlockStyleHelper
{
    public const MAX_WIDTHS = [
        'narrow' => '42rem',
        'default' => '64rem',
        'wide' => '80rem',
        'full' => '100%',
    ];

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
