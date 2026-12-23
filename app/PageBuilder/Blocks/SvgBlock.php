<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class SvgBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'svg';
    }

    public function label(): string
    {
        return 'SVG';
    }

    public function view(): string
    {
        return 'theme::blocks.svg';
    }

    public function category(): string
    {
        return 'Atomic';
    }

    public function icon(): string
    {
        return 'heroicon-o-sparkles';
    }

    public function keywords(): array
    {
        return ['svg', 'icon', 'logo', 'vector', 'atomic'];
    }

    public function defaultData(): array
    {
        return [
            'svg_markup' => '<svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/></svg>',
            'width' => '48px',
            'aria_label' => 'Decorative icon',
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'svg_markup', 'label' => 'Inline SVG Markup (sanitized)', 'type' => 'textarea'],
            ['name' => 'width', 'label' => 'Width', 'type' => 'text', 'placeholder' => '48px'],
            ['name' => 'aria_label', 'label' => 'Accessible Label', 'type' => 'text'],
        ];
    }

    /**
     * Strictly sanitize inline SVG markup server-side:
     * strips <script>, <foreignObject>, <use> with external href, on* handlers, and javascript:/data: URIs.
     */
    public static function sanitizeSvg(string $markup): string
    {
        $clean = trim($markup);
        if ($clean === '') {
            return '';
        }

        // Strip dangerous elements completely
        $clean = preg_replace('/<\s*(script|foreignObject|iframe|object|embed|style)[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $clean) ?? '';
        $clean = preg_replace('/<\s*(script|foreignObject|iframe|object|embed)[^>]*\/?\s*>/is', '', $clean) ?? '';

        // Strip <use> pointing to external http(s):// or data:/javascript:
        $clean = preg_replace('/<\s*use\b[^>]*(?:href|xlink:href)\s*=\s*["\']?\s*(?:https?:|\/\/|javascript:|data:)[^>]*\/?\s*>/is', '', $clean) ?? '';

        // Strip inline event handlers (on*)
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? '';

        // Strip javascript:/data:/vbscript: URIs in attributes
        $clean = preg_replace('/\s+(?:href|xlink:href|src)\s*=\s*["\']?\s*(?:javascript:|data:|vbscript:)[^"\'\s>]*/i', '', $clean) ?? '';

        return trim($clean);
    }
}
