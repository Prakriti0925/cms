<?php

declare(strict_types=1);

namespace App\Licensing;

class MarketplaceCatalogValidator
{
    /**
     * Validate and sanitize a raw `/api/v1/catalog` `data` array.
     * Invalid items are dropped individually; returns null if top-level payload is not a list.
     *
     * @return array<int, array<string, mixed>>|null
     */
    public static function sanitizeCatalog(mixed $raw, bool $requireHttps = false): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $clean = [];
        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }
            $validated = self::sanitizeProduct($item, $requireHttps);
            if ($validated !== null) {
                $clean[] = $validated;
            }
        }

        return $clean;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    public static function sanitizeProduct(array $item, bool $requireHttps = false): ?array
    {
        $slug = is_string($item['slug'] ?? null) ? trim($item['slug']) : '';
        $name = is_string($item['name'] ?? null) ? trim($item['name']) : '';

        if ($slug === '' || $name === '' || preg_match('/^[a-z0-9][a-z0-9_-]*$/i', $slug) !== 1) {
            return null;
        }

        $sanitized = $item;
        $sanitized['slug'] = $slug;
        $sanitized['name'] = mb_substr($name, 0, 160);
        $sanitized['version'] = is_string($item['version'] ?? null) ? mb_substr(trim($item['version']), 0, 32) : '1.0.0';
        $sanitized['type'] = is_string($item['type'] ?? $item['product_type'] ?? null)
            ? trim((string) ($item['type'] ?? $item['product_type']))
            : 'plugin';
        $sanitized['category'] = is_string($item['category'] ?? null) && trim($item['category']) !== ''
            ? mb_substr(trim($item['category']), 0, 80)
            : 'General';

        foreach (['demo_url', 'product_url', 'url', 'featured_image', 'image_url', 'thumbnail'] as $urlField) {
            if (array_key_exists($urlField, $sanitized)) {
                $sanitized[$urlField] = self::sanitizeExternalUrl($sanitized[$urlField], $requireHttps);
            }
        }

        if (isset($sanitized['screenshots']) && is_array($sanitized['screenshots'])) {
            $sanitized['screenshots'] = array_values(array_filter(
                array_map(fn ($u) => self::sanitizeExternalUrl($u, $requireHttps), $sanitized['screenshots']),
                fn ($u) => $u !== null,
            ));
        }

        return $sanitized;
    }

    public static function sanitizeExternalUrl(mixed $url, bool $requireHttps = false): ?string
    {
        if (! is_string($url)) {
            return null;
        }
        $trimmed = trim($url);
        if ($trimmed === '' || strlen($trimmed) > 500) {
            return null;
        }
        $parts = parse_url($trimmed);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }
        $scheme = strtolower($parts['scheme']);
        if ($requireHttps) {
            return $scheme === 'https' ? $trimmed : null;
        }

        return in_array($scheme, ['https', 'http'], true) ? $trimmed : null;
    }
}
