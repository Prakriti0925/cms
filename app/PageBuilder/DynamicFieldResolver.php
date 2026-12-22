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

    /**
     * @param  array{page?: ?Page, post?: ?Post, author?: ?User}  $context
     */
    private function resolveTag(string $tag, array $context): ?string
    {
        $page = $context['page'] ?? null;
        $post = $context['post'] ?? null;
        $author = $context['author'] ?? $post?->author ?? $page?->author;

        return match ($tag) {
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
