<?php

namespace App\PageBuilder;

class PageHealthChecker
{
    /**
     * Run pre-publish SEO, accessibility, link, and contrast checks.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<int, array{level: string, code: string, message: string, block_index: ?int}>
     */
    public function check(array $blocks, ?string $metaDescription = null, ?string $pageSlug = null): array
    {
        $issues = [];

        $desc = trim((string) $metaDescription);
        if ($desc === '') {
            $issues[] = [
                'level' => 'warning',
                'code' => 'missing_meta_description',
                'message' => 'SEO meta description is empty.',
                'block_index' => null,
            ];
        } elseif (mb_strlen($desc) > 160) {
            $issues[] = [
                'level' => 'warning',
                'code' => 'long_meta_description',
                'message' => 'SEO meta description exceeds 160 characters ('.mb_strlen($desc).').',
                'block_index' => null,
            ];
        }

        $h1Count = 0;
        $tocHeadingCount = 0;
        $hasToc = false;

        foreach ($blocks as $idx => $block) {
            $type = (string) ($block['type'] ?? '');
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];
            $style = is_array($data['style'] ?? null) ? $data['style'] : [];

            if ($type === 'table_of_contents') {
                $hasToc = true;
            }

            if ($type === 'heading' && in_array(strtolower((string) ($data['level'] ?? 'h2')), ['h2', 'h3', 'h4'], true)) {
                $tocHeadingCount++;
            }

            if ($type === 'breadcrumbs' && $pageSlug === 'home') {
                $issues[] = [
                    'level' => 'warning',
                    'code' => 'breadcrumbs_on_home',
                    'message' => 'Breadcrumbs block #'.($idx + 1).' should not be placed on the home page.',
                    'block_index' => $idx,
                ];
            }

            if (in_array($type, ['map_embed', 'embed'], true) && trim((string) ($data['title'] ?? '')) === '') {
                $issues[] = [
                    'level' => 'warning',
                    'code' => 'missing_embed_title',
                    'message' => ucfirst($type).' block #'.($idx + 1).' is missing an accessible title attribute.',
                    'block_index' => $idx,
                ];
            }

            if ($type === 'hero' || ($type === 'heading' && strtolower((string) ($data['level'] ?? 'h2')) === 'h1')) {
                $h1Count++;
            }

            if ($type === 'image' && trim((string) ($data['alt'] ?? '')) === '') {
                $issues[] = [
                    'level' => 'warning',
                    'code' => 'missing_image_alt',
                    'message' => 'Image block #'.($idx + 1).' is missing alt text.',
                    'block_index' => $idx,
                ];
            }

            foreach (['cta_url', 'button_url'] as $urlKey) {
                if (array_key_exists($urlKey, $data)) {
                    $url = trim((string) $data[$urlKey]);
                    if ($url === '' || $url === '#') {
                        $issues[] = [
                            'level' => 'warning',
                            'code' => 'placeholder_url',
                            'message' => ucfirst($type).' block #'.($idx + 1).' has an empty or placeholder (#) URL.',
                            'block_index' => $idx,
                        ];
                    }
                }
            }

            if ($type === 'buttons' && is_array($data['buttons'] ?? null)) {
                foreach ($data['buttons'] as $btn) {
                    $url = trim((string) ($btn['url'] ?? ''));
                    if ($url === '' || $url === '#') {
                        $issues[] = [
                            'level' => 'warning',
                            'code' => 'placeholder_url',
                            'message' => 'Buttons block #'.($idx + 1).' contains an empty or placeholder (#) URL.',
                            'block_index' => $idx,
                        ];
                        break;
                    }
                }
            }

            $bg = is_string($style['background'] ?? $style['bg_color'] ?? null)
                ? trim((string) ($style['background'] ?? $style['bg_color']))
                : '';
            $fg = is_string($style['text_color'] ?? null) ? trim($style['text_color']) : '';
            if ($bg !== '' && $fg !== '') {
                $ratio = $this->contrastRatio($bg, $fg);
                if ($ratio !== null && $ratio < 4.5) {
                    $issues[] = [
                        'level' => 'warning',
                        'code' => 'low_contrast',
                        'message' => sprintf('Block #%d has low WCAG color contrast (%.2f:1; recommended >= 4.5:1).', $idx + 1, $ratio),
                        'block_index' => $idx,
                    ];
                }
            }
        }

        if ($hasToc && $tocHeadingCount < 2) {
            $issues[] = [
                'level' => 'warning',
                'code' => 'toc_insufficient_headings',
                'message' => 'Table of Contents requires at least 2 H2–H4 headings to be useful.',
                'block_index' => null,
            ];
        }

        if ($h1Count === 0) {
            $issues[] = [
                'level' => 'warning',
                'code' => 'missing_h1',
                'message' => 'Page has no H1 heading (add a Hero or H1 Heading block).',
                'block_index' => null,
            ];
        } elseif ($h1Count > 1) {
            $issues[] = [
                'level' => 'warning',
                'code' => 'multiple_h1',
                'message' => "Page has {$h1Count} H1 headings (recommended: exactly 1).",
                'block_index' => null,
            ];
        }

        return $issues;
    }

    public function contrastRatio(string $hex1, string $hex2): ?float
    {
        $l1 = $this->relativeLuminance($hex1);
        $l2 = $this->relativeLuminance($hex2);

        if ($l1 === null || $l2 === null) {
            return null;
        }

        $lighter = max($l1, $l2);
        $darker = min($l1, $l2);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    private function relativeLuminance(string $hex): ?float
    {
        $clean = ltrim(trim($hex), '#');
        if (strlen($clean) === 3) {
            $clean = $clean[0].$clean[0].$clean[1].$clean[1].$clean[2].$clean[2];
        }

        if (! preg_match('/^[0-9a-f]{6}$/i', $clean)) {
            return null;
        }

        $rgb = [
            hexdec(substr($clean, 0, 2)) / 255,
            hexdec(substr($clean, 2, 2)) / 255,
            hexdec(substr($clean, 4, 2)) / 255,
        ];

        $linear = array_map(
            fn (float $c): float => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4,
            $rgb,
        );

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }
}
