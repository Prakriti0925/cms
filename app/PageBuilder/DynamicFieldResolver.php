<?php

namespace App\PageBuilder;

use App\Content\Models\Page;
use App\Content\Models\Post;
use App\Core\Models\SiteSetting;
use App\Models\User;

class DynamicFieldResolver
{
    private const TOKEN_PATTERN = '/\{\{\s*([a-zA-Z0-9_.]+)(?:\s*\|\s*(?:"([^"]*)"|\'([^\']*)\'))?\s*\}\}/';

    /**
     * Resolve dynamic field placeholders recursively across a block's data array.
     *
     * @param  array<string, mixed>  $data
     * @param  array{page?: ?Page, post?: ?Post, author?: ?User}  $context
     * @return array<string, mixed>
     */
    public function resolve(array $data, array $context = []): array
    {
        $resolved = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $resolved[$key] = $this->resolve($value, $context);
            } elseif (is_string($value)) {
                $isUrlField = is_string($key) && (str_ends_with($key, '_url') || $key === 'url' || $key === 'href');
                $resolved[$key] = $this->resolveString($value, $context, $isUrlField);
            } else {
                $resolved[$key] = $value;
            }
        }

        return $resolved;
    }

    /**
     * @param  array{page?: ?Page, post?: ?Post, author?: ?User}  $context
     */
    public function resolveString(string $input, array $context = [], bool $isUrl = false): string
    {
        if (! str_contains($input, '{{')) {
            return $isUrl ? $this->sanitizeUrl($input) : $input;
        }

        $result = preg_replace_callback(self::TOKEN_PATTERN, function (array $matches) use ($context): string {
            $tag = $matches[1];
            $fallback = $matches[2] ?? ($matches[3] ?? '');

            $value = $this->resolveTag($tag, $context);

            if ($value === null || $value === '') {
                return $fallback;
            }

            return $value;
        }, $input) ?? $input;

        return $isUrl ? $this->sanitizeUrl($result) : $result;
    }

    private const DENIED_FIELD_KEYS = [
        'password',
        'remember_token',
        'api_token',
        'secret',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * @param  array{page?: ?Page, post?: ?Post, author?: ?User, item?: mixed, fields?: array<string, mixed>}  $context
     */
    private function resolveTag(string $tag, array $context): ?string
    {
        $page = $context['page'] ?? null;
        $post = $context['post'] ?? null;
        $author = $context['author'] ?? $post?->author ?? $page?->author;

        if (str_starts_with($tag, 'item.')) {
            return $this->resolveItemTag(substr($tag, 5), $context['item'] ?? null);
        }

        if (str_starts_with($tag, 'field.')) {
            return $this->resolveSafeMetaKey(substr($tag, 6), $context['fields'] ?? null);
        }

        if (str_starts_with($tag, 'post.meta.')) {
            $meta = $post instanceof Post && is_array($post->getAttribute('meta')) ? $post->getAttribute('meta') : null;

            return $this->resolveSafeMetaKey(substr($tag, 10), $meta);
        }

        if (str_starts_with($tag, 'page.meta.')) {
            $meta = $page instanceof Page && is_array($page->getAttribute('meta')) ? $page->getAttribute('meta') : null;

            return $this->resolveSafeMetaKey(substr($tag, 10), $meta);
        }

        $resolved = match ($tag) {
            'site.name' => (string) SiteSetting::getValue('site.name', config('app.name', 'CMS')),
            'page.title' => $page instanceof Page ? $page->title : null,
            'post.title' => $post instanceof Post ? $post->title : null,
            'post.excerpt' => $post instanceof Post ? $post->excerpt : null,
            'post.featured_media.url' => $post instanceof Post && $post->featuredMedia !== null
                ? '/storage/'.ltrim($post->featuredMedia->path, '/')
                : null,
            'author.name' => $author instanceof User ? $author->name : null,
            default => null,
        };

        $filtered = app(\App\Extensions\HookRegistry::class)->applyFilters('cms.dynamic_fields.resolve', $resolved, $tag, $context);

        return is_scalar($filtered) ? (string) $filtered : null;
    }

    private function resolveItemTag(string $field, mixed $item): ?string
    {
        if ($item === null) {
            return null;
        }

        if (is_array($item)) {
            $val = data_get($item, $field);

            return is_scalar($val) ? (string) $val : null;
        }

        if ($item instanceof Post) {
            return match ($field) {
                'title' => (string) $item->title,
                'excerpt' => (string) ($item->excerpt ?? ''),
                'url' => '/blog/'.ltrim((string) $item->slug, '/'),
                'published_at' => $item->published_at?->toFormattedDateString(),
                'featured_media.url' => $item->featuredMedia !== null
                    ? '/storage/'.ltrim($item->featuredMedia->path, '/')
                    : null,
                'author.name' => $item->author?->name,
                'category.name' => $item->category?->name,
                default => null,
            };
        }

        if ($item instanceof Page) {
            return match ($field) {
                'title' => (string) $item->title,
                'excerpt' => (string) ($item->meta_description ?? ''),
                'url' => $item->slug === 'home' ? '/' : '/'.ltrim((string) $item->slug, '/'),
                'published_at' => $item->published_at?->toFormattedDateString(),
                'author.name' => $item->author?->name,
                default => null,
            };
        }

        return null;
    }

    /**
     * @param  array<string, mixed>|null  $map
     */
    private function resolveSafeMetaKey(string $key, ?array $map): ?string
    {
        if ($map === null || $key === '') {
            return null;
        }

        $lower = strtolower($key);
        foreach (self::DENIED_FIELD_KEYS as $denied) {
            if ($lower === $denied || str_contains($lower, $denied)) {
                return null;
            }
        }

        if (! array_key_exists($key, $map)) {
            return null;
        }

        $value = $map[$key];

        return is_scalar($value) ? (string) $value : null;
    }

    private function sanitizeUrl(string $url): string
    {
        $trimmed = trim(preg_replace('/[\x00-\x1F\x7F]+/', '', $url) ?? '');
        $lower = strtolower($trimmed);

        foreach (['javascript:', 'data:', 'vbscript:'] as $unsafe) {
            if (str_starts_with($lower, $unsafe)) {
                return '#';
            }
        }

        return $trimmed;
    }
}
