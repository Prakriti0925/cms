<?php

namespace App\PageBuilder;

class PageAssetCollector
{
    /** @var array<int, string> */
    private array $css = [];

    /** @var array<int, string> */
    private array $js = [];

    /** @var array<int, string> */
    private array $compiledCss = [];

    public function reset(): void
    {
        $this->css = [];
        $this->js = [];
        $this->compiledCss = [];
    }

    /**
     * @param  array{css?: array<int, string>, js?: array<int, string>}  $assets
     */
    public function addAssets(array $assets): void
    {
        foreach (($assets['css'] ?? []) as $path) {
            if (is_string($path)) {
                $this->addCss($path);
            }
        }

        foreach (($assets['js'] ?? []) as $path) {
            if (is_string($path)) {
                $this->addJs($path);
            }
        }
    }

    public function addCss(string $path): void
    {
        $safe = self::validateAssetPath($path);
        if ($safe !== null && ! in_array($safe, $this->css, true)) {
            $this->css[] = $safe;
        }
    }

    public function addJs(string $path): void
    {
        $safe = self::validateAssetPath($path);
        if ($safe !== null && ! in_array($safe, $this->js, true)) {
            $this->js[] = $safe;
        }
    }

    public function addCompiledCss(string $css): void
    {
        $trimmed = trim($css);
        if ($trimmed !== '' && ! in_array($trimmed, $this->compiledCss, true)) {
            $this->compiledCss[] = $trimmed;
        }
    }

    /**
     * @param  array{css?: array<int, string>, js?: array<int, string>}  $manifest
     */
    public function merge(array $manifest, string $compiledCss = ''): void
    {
        $this->addAssets($manifest);
        if ($compiledCss !== '') {
            $this->addCompiledCss($compiledCss);
        }
    }

    /**
     * @return array{css: array<int, string>, js: array<int, string>}
     */
    public function manifest(): array
    {
        return [
            'css' => $this->css,
            'js' => $this->js,
        ];
    }

    public function compiledCss(): string
    {
        return implode("\n", $this->compiledCss);
    }

    /**
     * Validate that an asset path is strictly a safe app-relative path (no external URLs, traversal, or script schemes).
     */
    public static function validateAssetPath(string $path): ?string
    {
        $trimmed = trim(preg_replace('/[\x00-\x1F\x7F]+/', '', $path) ?? '');
        if ($trimmed === '') {
            return null;
        }

        // Must start with a single leading slash (app-relative same-origin path), not //protocol-relative
        if (! str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//')) {
            return null;
        }

        // Reject path traversal and HTML/CSS breaking characters
        if (str_contains($trimmed, '..') || preg_match('/[<>"\'`\\\\\s]/', $trimmed)) {
            return null;
        }

        $lower = strtolower($trimmed);
        foreach (['javascript:', 'data:', 'vbscript:', 'file:'] as $unsafe) {
            if (str_contains($lower, $unsafe)) {
                return null;
            }
        }

        return $trimmed;
    }

    public function renderStyleTags(): string
    {
        $out = [];
        foreach ($this->css as $href) {
            $out[] = '<link rel="stylesheet" href="'.e($href).'">';
        }
        $inline = $this->compiledCss();
        if ($inline !== '') {
            $out[] = '<style id="cms-dynamic-styles">'."\n".$inline."\n".'</style>';
        }

        return implode("\n", $out);
    }

    public function renderScriptTags(): string
    {
        $out = [];
        foreach ($this->js as $src) {
            $out[] = '<script type="module" defer src="'.e($src).'"></script>';
        }

        return implode("\n", $out);
    }
}
