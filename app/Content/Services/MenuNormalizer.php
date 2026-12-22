<?php

namespace App\Content\Services;

use App\Content\Models\Menu;
use App\Content\Models\Page;
use App\Content\Models\Post;

class MenuNormalizer
{
    /**
     * Normalize a Menu model into a safe, render-ready structure.
     *
     * @return array{variant: string, items: array<int, array{label: string, url: ?string, open_in_new_tab: bool, children: array<int, array{label: string, url: string, open_in_new_tab: bool, children: array<int, never>}>}>}
     */
    public function normalizeMenu(?Menu $menu, string $location = 'primary', ?string $variantOverride = null): array
    {
        $defaultVariant = $location === 'footer' ? 'inline_bar' : 'inline';
        $allowed = $location === 'footer' ? Menu::FOOTER_VARIANTS : Menu::PRIMARY_VARIANTS;

        $variant = $variantOverride !== null && array_key_exists($variantOverride, $allowed)
            ? $variantOverride
            : ($menu?->resolvedVariant() ?? $defaultVariant);

        $rawItems = is_array($menu?->items) ? $menu->items : [];

        return [
            'variant' => $variant,
            'items' => $this->normalizeItems($rawItems, maxDepth: 1, allowHeadingWithoutUrl: $location === 'footer' && $variant === 'columns'),
        ];
    }

    /**
     * Normalize raw menu items recursively up to $maxDepth (1 = parent + 1 level of children).
     *
     * @param  array<int, mixed>  $items
     * @return array<int, array<string, mixed>>
     */
    public function normalizeItems(array $items, int $maxDepth = 1, bool $allowHeadingWithoutUrl = false, int $currentDepth = 0): array
    {
        $normalized = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = is_string($item['label'] ?? null) ? trim($item['label']) : '';
            if ($label === '') {
                continue;
            }

            $children = [];
            if ($currentDepth < $maxDepth && ! empty($item['children']) && is_array($item['children'])) {
                $children = $this->normalizeItems($item['children'], $maxDepth, false, $currentDepth + 1);
            }

            $url = $this->resolveUrl($item);

            if ($url === null) {
                if ($allowHeadingWithoutUrl && $currentDepth === 0 && $children !== []) {
                    // Footer column headings may omit a direct URL when they have valid child links.
                } else {
                    continue;
                }
            }

            $normalized[] = [
                'label' => $label,
                'url' => $url,
                'open_in_new_tab' => (bool) ($item['open_in_new_tab'] ?? false),
                'children' => $children,
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function resolveUrl(array $item): ?string
    {
        $source = is_string($item['source'] ?? null) ? $item['source'] : 'custom';
        $targetId = isset($item['target_id']) && is_numeric($item['target_id']) ? (int) $item['target_id'] : null;

        if ($source === 'page' && $targetId !== null) {
            $page = Page::query()->published()->find($targetId);
            if ($page !== null) {
                return $page->slug === 'home' ? '/' : '/'.$page->slug;
            }

            // Fall back to stored URL if explicitly provided and safe; otherwise skip unpublished/deleted target.
            return $this->sanitizeUrl($item['url'] ?? null);
        }

        if ($source === 'post' && $targetId !== null) {
            $post = Post::query()->published()->find($targetId);
            if ($post !== null) {
                return '/posts/'.$post->slug;
            }

            return $this->sanitizeUrl($item['url'] ?? null);
        }

        return $this->sanitizeUrl($item['url'] ?? null);
    }

    public function sanitizeUrl(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim(preg_replace('/[\x00-\x1F\x7F]+/', '', $url) ?? '');
        if ($trimmed === '') {
            return null;
        }

        $lower = strtolower($trimmed);
        foreach (['javascript:', 'data:', 'vbscript:'] as $unsafe) {
            if (str_starts_with($lower, $unsafe)) {
                return null;
            }
        }

        return $trimmed;
    }
}
