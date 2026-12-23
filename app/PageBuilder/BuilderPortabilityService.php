<?php

declare(strict_types=1);

namespace App\PageBuilder;

use App\PageBuilder\Models\GlobalClass;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use InvalidArgumentException;

class BuilderPortabilityService
{
    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly HtmlSanitizer $sanitizer,
    ) {}

    /**
     * Export a block (or set of global classes) to a portable JSON string.
     *
     * @param  array<string, mixed>  $block
     */
    public function exportBlock(array $block): string
    {
        return (string) json_encode([
            'format' => 'cms-block-v1',
            'exported_at' => now()->toIso8601String(),
            'block' => $block,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Import and strictly sanitize a single block JSON payload.
     *
     * @return array<string, mixed>
     */
    public function importBlock(string $json): array
    {
        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            throw new InvalidArgumentException('Invalid JSON payload.');
        }

        $block = is_array($decoded['block'] ?? null) ? $decoded['block'] : $decoded;
        $type = is_string($block['type'] ?? null) ? $block['type'] : '';

        if ($type === '' || $this->registry->get($type) === null) {
            throw new InvalidArgumentException("Unknown or unregistered block type: {$type}");
        }

        return $this->sanitizeBlockRecursive($block);
    }

    /**
     * Import a JSON set of GlobalClass definitions with conflict mode (skip|rename|overwrite).
     *
     * @return array{imported: int, skipped: int}
     */
    public function importGlobalClasses(string $json, string $conflictMode = 'skip'): array
    {
        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            throw new InvalidArgumentException('Invalid GlobalClass JSON payload.');
        }

        $items = is_array($decoded['global_classes'] ?? null) ? $decoded['global_classes'] : $decoded;
        $imported = 0;
        $skipped = 0;

        foreach ($items as $item) {
            if (! is_array($item) || empty($item['name'])) {
                continue;
            }

            $baseSlug = Str::slug((string) ($item['slug'] ?? $item['name']));
            if ($baseSlug === '') {
                continue;
            }

            $exists = GlobalClass::query()->where('slug', $baseSlug)->exists();
            if ($exists && $conflictMode === 'skip') {
                $skipped++;

                continue;
            }

            $slug = ($exists && $conflictMode === 'rename')
                ? $baseSlug.'-'.Str::lower(Str::random(4))
                : $baseSlug;

            $styles = is_array($item['styles'] ?? null) ? $item['styles'] : [];

            GlobalClass::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => (string) $item['name'],
                    'category' => isset($item['category']) ? (string) $item['category'] : null,
                    'styles' => BlockStyleHelper::normalizeStyleSchema($styles),
                    'created_by' => Auth::id(),
                ]
            );
            $imported++;
        }

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    private function sanitizeBlockRecursive(array $block): array
    {
        $block['id'] = Str::uuid()->toString();
        unset($block['locks']);

        $data = is_array($block['data'] ?? null) ? $block['data'] : [];

        foreach (['body', 'description', 'subheading'] as $richKey) {
            if (isset($data[$richKey]) && (is_string($data[$richKey]) || is_array($data[$richKey]))) {
                $data[$richKey] = $this->sanitizer->sanitize($data[$richKey]);
            }
        }

        foreach (['url', 'cta_url', 'button_url', 'media_url'] as $urlKey) {
            if (isset($data[$urlKey]) && is_string($data[$urlKey])) {
                $trimmed = trim(preg_replace('/[\x00-\x1F\x7F]+/', '', $data[$urlKey]) ?? '');
                $lower = strtolower($trimmed);
                foreach (['javascript:', 'data:', 'vbscript:', 'file:'] as $unsafe) {
                    if (str_starts_with($lower, $unsafe)) {
                        $trimmed = '#';
                        break;
                    }
                }
                $data[$urlKey] = $trimmed;
            }
        }

        if (isset($data['blocks']) && is_array($data['blocks'])) {
            $data['blocks'] = array_values(array_map(
                fn (mixed $child): array => is_array($child) ? $this->sanitizeBlockRecursive($child) : [],
                array_filter($data['blocks'], static fn (mixed $c): bool => is_array($c) && ! empty($c['type']))
            ));
        }

        $block['data'] = $data;

        return $block;
    }
}
