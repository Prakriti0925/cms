<?php

namespace App\PageBuilder;

use InvalidArgumentException;

class PatternRegistry
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $patterns = [];

    /**
     * @param  array{label: string, description?: string, category?: string, blocks: array<int, array<string, mixed>>, thumbnail?: ?string}  $pattern
     */
    public function register(string $key, array $pattern, bool $overwrite = false): void
    {
        if (! $overwrite && isset($this->patterns[$key])) {
            throw new InvalidArgumentException("Pattern \"{$key}\" is already registered.");
        }

        $this->patterns[$key] = [
            'key' => $key,
            'label' => (string) ($pattern['label'] ?? $key),
            'description' => (string) ($pattern['description'] ?? ''),
            'category' => (string) ($pattern['category'] ?? 'General'),
            'blocks' => is_array($pattern['blocks'] ?? null) ? array_values($pattern['blocks']) : [],
            'thumbnail' => $pattern['thumbnail'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function get(string $key): ?array
    {
        return $this->patterns[$key] ?? null;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->patterns;
    }
}
