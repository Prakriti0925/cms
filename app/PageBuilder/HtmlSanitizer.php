<?php

namespace App\PageBuilder;

use Illuminate\Support\Str;

class HtmlSanitizer
{
    public const ALLOWED_TAGS = '<p><br><strong><em><ul><ol><li><a><h2><h3><blockquote>';

    public const ALLOWED_JSON_NODES = [
        'doc',
        'paragraph',
        'hardBreak',
        'text',
        'bulletList',
        'orderedList',
        'listItem',
        'heading',
        'blockquote',
    ];

    public const ALLOWED_JSON_MARKS = [
        'bold',
        'italic',
        'link',
    ];

    /**
     * Sanitize either an HTML string or a Tiptap-structured JSON document array.
     *
     * @param  string|array<string, mixed>|null  $value
     */
    public function sanitize(string|array|null $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_array($value)) {
            return $this->sanitizeJsonToHtml($value);
        }

        return $this->sanitizeHtml($value);
    }

    /**
     * Strictly sanitize an HTML fragment using an explicit tag & attribute allowlist.
     */
    public function sanitizeHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        // First pass through Symfony/Laravel HTML sanitizer to strip malformed markup & scripts.
        $cleaned = Str::sanitizeHtml($html);

        // Enforce explicit tag allowlist.
        $cleaned = strip_tags($cleaned, self::ALLOWED_TAGS);

        // Strip inline event handlers and style attributes.
        $cleaned = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/\s+style\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $cleaned) ?? $cleaned;

        // Validate all href attributes against safe URL schemes.
        $cleaned = preg_replace_callback(
            '/\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i',
            function (array $matches): string {
                $rawUrl = $matches[1] !== '' ? $matches[1] : ($matches[2] !== '' ? $matches[2] : ($matches[3] ?? ''));
                $safe = $this->sanitizeUrl($rawUrl);

                return $safe !== null ? 'href="'.e($safe).'"' : 'href="#"';
            },
            $cleaned,
        ) ?? $cleaned;

        return trim($cleaned);
    }

    /**
     * Recursively sanitize a Tiptap JSON document and render it to safe allowlisted HTML.
     *
     * @param  array<string, mixed>  $node
     */
    public function sanitizeJsonToHtml(array $node): string
    {
        $type = is_string($node['type'] ?? null) ? $node['type'] : '';

        if (! in_array($type, self::ALLOWED_JSON_NODES, true)) {
            return '';
        }

        if ($type === 'text') {
            $text = e((string) ($node['text'] ?? ''));
            $marks = is_array($node['marks'] ?? null) ? $node['marks'] : [];

            foreach ($marks as $mark) {
                if (! is_array($mark)) {
                    continue;
                }

                $markType = is_string($mark['type'] ?? null) ? $mark['type'] : '';
                if (! in_array($markType, self::ALLOWED_JSON_MARKS, true)) {
                    continue;
                }

                if ($markType === 'bold') {
                    $text = "<strong>{$text}</strong>";
                } elseif ($markType === 'italic') {
                    $text = "<em>{$text}</em>";
                } elseif ($markType === 'link') {
                    $href = $this->sanitizeUrl($mark['attrs']['href'] ?? null) ?? '#';
                    $text = '<a href="'.e($href).'">'.$text.'</a>';
                }
            }

            return $text;
        }

        if ($type === 'hardBreak') {
            return '<br>';
        }

        $childrenHtml = '';
        if (! empty($node['content']) && is_array($node['content'])) {
            foreach ($node['content'] as $child) {
                if (is_array($child)) {
                    $childrenHtml .= $this->sanitizeJsonToHtml($child);
                }
            }
        }

        return match ($type) {
            'doc' => $childrenHtml,
            'paragraph' => "<p>{$childrenHtml}</p>",
            'bulletList' => "<ul>{$childrenHtml}</ul>",
            'orderedList' => "<ol>{$childrenHtml}</ol>",
            'listItem' => "<li>{$childrenHtml}</li>",
            'blockquote' => "<blockquote>{$childrenHtml}</blockquote>",
            'heading' => $this->renderHeading($node, $childrenHtml),
            default => '',
        };
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function renderHeading(array $node, string $childrenHtml): string
    {
        $level = (int) ($node['attrs']['level'] ?? 2);
        $safeLevel = in_array($level, [2, 3], true) ? $level : 2;

        return "<h{$safeLevel}>{$childrenHtml}</h{$safeLevel}>";
    }

    public function sanitizeUrl(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $cleaned = trim(preg_replace('/[\x00-\x1F\x7F]+/', '', $url) ?? '');
        if ($cleaned === '') {
            return null;
        }

        $lower = strtolower($cleaned);

        foreach (['javascript:', 'data:', 'vbscript:', 'file:'] as $unsafe) {
            if (str_starts_with($lower, $unsafe)) {
                return null;
            }
        }

        if (
            str_starts_with($cleaned, '/')
            || str_starts_with($cleaned, '#')
            || str_starts_with($lower, 'http://')
            || str_starts_with($lower, 'https://')
            || str_starts_with($lower, 'mailto:')
            || str_starts_with($lower, 'tel:')
        ) {
            return $cleaned;
        }

        return null;
    }
}
