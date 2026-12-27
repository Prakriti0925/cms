<?php

declare(strict_types=1);

namespace App\PageBuilder;

class BlockIdNormalizer
{
    /**
     * Recursively ensure every block in the document has a stable, deterministic ID.
     * Existing valid IDs are preserved untouched. Missing IDs receive a deterministic
     * UUID-formatted identifier derived from page ID, structural path, and block type
     * so show(), canvas(), render(), and renderFragment() always agree on the same ID.
     *
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    public static function normalize(array $document, ?int $pageId = null): array
    {
        $blocks = is_array($document['blocks'] ?? null) ? $document['blocks'] : [];
        $document['blocks'] = self::normalizeList($blocks, (string) ($pageId ?? 0), 'root');

        return $document;
    }

    /**
     * @param  array<int, mixed>  $blocks
     * @return array<int, array<string, mixed>>
     */
    private static function normalizeList(array $blocks, string $seed, string $path): array
    {
        $normalized = [];
        $position = 0;

        foreach ($blocks as $block) {
            if (! is_array($block) || empty($block['type']) || ! is_string($block['type'])) {
                continue;
            }

            $currentPath = "{$path}.{$position}";
            if (! is_string($block['id'] ?? null) || trim($block['id']) === '') {
                $block['id'] = self::deterministicUuid("{$seed}:{$currentPath}:{$block['type']}");
            }

            $data = is_array($block['data'] ?? null) ? $block['data'] : [];

            if (is_array($data['blocks'] ?? null)) {
                $data['blocks'] = self::normalizeList($data['blocks'], $seed, "{$currentPath}.blocks");
            }

            foreach (['columns', 'tabs', 'items', 'slides'] as $containerKey) {
                if (! is_array($data[$containerKey] ?? null)) {
                    continue;
                }
                foreach ($data[$containerKey] as $entryIndex => $entry) {
                    if (is_array($entry) && is_array($entry['blocks'] ?? null)) {
                        $data[$containerKey][$entryIndex]['blocks'] = self::normalizeList(
                            $entry['blocks'],
                            $seed,
                            "{$currentPath}.{$containerKey}.{$entryIndex}",
                        );
                    }
                }
            }

            $block['data'] = $data;
            $normalized[] = $block;
            $position++;
        }

        return $normalized;
    }

    private static function deterministicUuid(string $input): string
    {
        $hash = sha1('cms-block-id:'.$input);

        return sprintf(
            '%s-%s-5%s-%s-%s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 13, 3),
            dechex((hexdec(substr($hash, 16, 2)) & 0x3F) | 0x80).substr($hash, 18, 2),
            substr($hash, 20, 12),
        );
    }
}
