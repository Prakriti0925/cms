<?php

declare(strict_types=1);

namespace App\PageBuilder;

use App\Core\Models\SiteSetting;

class DesignSystemService
{
    public const SETTING_KEY = 'design_system.tokens';

    /**
     * @return array{
     *     colors: array<string, string>,
     *     spacing: array<string, string>,
     *     radii: array<string, string>,
     *     shadows: array<string, string>,
     *     typography: array<string, array<string, string>>
     * }
     */
    public function defaults(): array
    {
        return [
            'colors' => [
                'primary' => '#2563eb',
                'secondary' => '#64748b',
                'accent' => '#d97706',
                'background' => '#ffffff',
                'surface' => '#f8fafc',
                'text' => '#0f172a',
                'muted' => '#64748b',
                'border' => '#e2e8f0',
                'success' => '#16a34a',
                'warning' => '#d97706',
                'danger' => '#dc2626',
                'info' => '#0284c7',
            ],
            'spacing' => [
                'xs' => '0.25rem',
                'sm' => '0.5rem',
                'md' => '1rem',
                'lg' => '1.5rem',
                'xl' => '2rem',
                '2xl' => '3rem',
            ],
            'radii' => [
                'none' => '0px',
                'sm' => '0.25rem',
                'md' => '0.5rem',
                'lg' => '1rem',
                'full' => '999px',
            ],
            'shadows' => BlockStyleHelper::SHADOW_PRESETS,
            'typography' => [
                'h1' => ['font_size' => '2.5rem', 'font_weight' => '700', 'line_height' => '1.15'],
                'h2' => ['font_size' => '2rem', 'font_weight' => '700', 'line_height' => '1.2'],
                'h3' => ['font_size' => '1.5rem', 'font_weight' => '600', 'line_height' => '1.25'],
                'h4' => ['font_size' => '1.25rem', 'font_weight' => '600', 'line_height' => '1.3'],
                'h5' => ['font_size' => '1.125rem', 'font_weight' => '600', 'line_height' => '1.35'],
                'h6' => ['font_size' => '1rem', 'font_weight' => '600', 'line_height' => '1.4'],
                'body' => ['font_size' => '1rem', 'font_weight' => '400', 'line_height' => '1.6'],
                'small' => ['font_size' => '0.875rem', 'font_weight' => '400', 'line_height' => '1.5'],
                'caption' => ['font_size' => '0.75rem', 'font_weight' => '500', 'line_height' => '1.4'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getTokens(): array
    {
        $stored = SiteSetting::getValue(self::SETTING_KEY, []);
        $defaults = $this->defaults();

        if (! is_array($stored) || $stored === []) {
            return $defaults;
        }

        return [
            'colors' => is_array($stored['colors'] ?? null) ? $stored['colors'] : $defaults['colors'],
            'spacing' => is_array($stored['spacing'] ?? null) ? $stored['spacing'] : $defaults['spacing'],
            'radii' => is_array($stored['radii'] ?? null) ? $stored['radii'] : $defaults['radii'],
            'shadows' => is_array($stored['shadows'] ?? null) ? $stored['shadows'] : $defaults['shadows'],
            'typography' => is_array($stored['typography'] ?? null) ? $stored['typography'] : $defaults['typography'],
        ];
    }

    /**
     * Validate, sanitize, and persist global design tokens.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function saveTokens(array $input): array
    {
        $current = $this->getTokens();
        $shadowSegment = '(?:inset\s+)?(?:0|-?[0-9.]+(?:px|rem))\s+(?:0|-?[0-9.]+(?:px|rem))(?:\s+(?:0|-?[0-9.]+(?:px|rem))){0,2}\s+(?:#[0-9a-f]{3,8}|rgba?\(\s*[0-9.,%\s]+\))';
        $sanitized = [
            'colors' => $this->sanitizeMap($input['colors'] ?? $current['colors'], '/^(?:#[0-9a-f]{3,8}|rgba?\(\s*[0-9.,%\s]+\)|transparent)$/i'),
            'spacing' => $this->sanitizeMap($input['spacing'] ?? $current['spacing'], '/^(?:0|[0-9.]+(?:px|rem|em|%))$/i'),
            'radii' => $this->sanitizeMap($input['radii'] ?? $current['radii'], '/^(?:0|[0-9.]+(?:px|rem|em|%))$/i'),
            'shadows' => $this->sanitizeMap($input['shadows'] ?? $current['shadows'], "/^(?:none|{$shadowSegment}(?:,\s*{$shadowSegment})*)$/i"),
            'typography' => $this->sanitizeTypography($input['typography'] ?? $current['typography']),
        ];

        SiteSetting::setValue(self::SETTING_KEY, $sanitized);

        return $sanitized;
    }

    /**
     * Compile deterministic :root CSS custom properties for Studio, Preview, and Published pages.
     *
     * @param  array<string, mixed>|null  $tokens
     */
    public function compileRootCss(?array $tokens = null): string
    {
        $data = $tokens ?? $this->getTokens();
        $decls = [];

        foreach (($data['colors'] ?? []) as $key => $val) {
            if (is_string($key) && is_string($val) && $val !== '') {
                $decls["--cms-color-{$key}"] = "--cms-color-{$key}: {$val}";
            }
        }

        foreach (($data['spacing'] ?? []) as $key => $val) {
            if (is_string($key) && is_string($val) && $val !== '') {
                $decls["--cms-space-{$key}"] = "--cms-space-{$key}: {$val}";
            }
        }

        foreach (($data['radii'] ?? []) as $key => $val) {
            if (is_string($key) && is_string($val) && $val !== '') {
                $decls["--cms-radius-{$key}"] = "--cms-radius-{$key}: {$val}";
            }
        }

        foreach (($data['shadows'] ?? []) as $key => $val) {
            if (is_string($key) && is_string($val) && $val !== '') {
                $decls["--cms-shadow-{$key}"] = "--cms-shadow-{$key}: {$val}";
            }
        }

        if ($decls === []) {
            return '';
        }

        return ":root {\n    ".implode(";\n    ", array_values($decls)).";\n}";
    }

    /**
     * @return array<string, string>
     */
    private function sanitizeMap(mixed $raw, string $valueRegex): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $key => $value) {
            if (! is_string($key) || (! is_string($value) && ! is_numeric($value))) {
                continue;
            }
            $cleanKey = strtolower(trim($key));
            $cleanVal = trim((string) $value);
            if (! preg_match('/^[a-z0-9][a-z0-9-]{0,31}$/', $cleanKey)) {
                continue;
            }
            if (preg_match('/[;{}<>`\\\\]|url\s*\(|expression\s*\(|javascript:/i', $cleanVal)) {
                continue;
            }
            if (preg_match($valueRegex, $cleanVal)) {
                $out[$cleanKey] = $cleanVal;
            }
        }

        return $out;
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function sanitizeTypography(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $allowedProps = [
            'font_size' => '/^[0-9.]+(?:rem|px|em|%)$/i',
            'font_weight' => '/^(?:[1-9]00|normal|bold)$/i',
            'line_height' => '/^[0-9.]+(?:rem|px|em|%)?$/i',
            'letter_spacing' => '/^-?[0-9.]+(?:rem|px|em)$/i',
        ];

        $out = [];
        foreach ($raw as $presetKey => $props) {
            if (! is_string($presetKey) || ! is_array($props)) {
                continue;
            }
            $cleanKey = strtolower(trim($presetKey));
            if (! preg_match('/^[a-z0-9][a-z0-9-]{0,31}$/', $cleanKey)) {
                continue;
            }
            $cleanProps = [];
            foreach ($allowedProps as $prop => $rx) {
                if (isset($props[$prop]) && (is_string($props[$prop]) || is_numeric($props[$prop]))) {
                    $v = trim((string) $props[$prop]);
                    if (preg_match($rx, $v)) {
                        $cleanProps[$prop] = $v;
                    }
                }
            }
            if ($cleanProps !== []) {
                $out[$cleanKey] = $cleanProps;
            }
        }

        return $out;
    }
}
