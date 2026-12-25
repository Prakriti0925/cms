<?php

declare(strict_types=1);

namespace App\PageBuilder;

use App\PageBuilder\Models\GlobalClass;
use App\PageBuilder\Models\PageTemplate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use InvalidArgumentException;

class BuilderPortabilityService
{
    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly HtmlSanitizer $sanitizer,
        private readonly DocumentSchema $schema,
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
     * Export one or more blocks as a portable template, including the global
     * classes referenced by those blocks.
     *
     * @param  array<int, mixed>  $blocks
     */
    public function exportTemplate(
        array $blocks,
        string $name,
        ?string $description = null,
        string $category = PageTemplate::CATEGORY_SECTION,
        int $schemaVersion = DocumentSchema::CURRENT_VERSION,
    ): string {
        $document = $this->schema->validate([
            'schema_version' => $schemaVersion,
            'blocks' => $blocks,
        ]);

        $globalClasses = $this->referencedGlobalClasses($document['blocks']);

        return (string) json_encode([
            'format' => 'cms-template-v1',
            'exported_at' => now()->toIso8601String(),
            'template' => [
                'name' => $name,
                'description' => $description,
                'category' => $this->normalizeCategory($category),
            ],
            'document' => $document,
            'global_classes' => $globalClasses,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Parse, validate, and sanitize a portable template payload.
     *
     * @return array{name: string, description: ?string, category: string, schema_version: int, blocks: array<int, array<string, mixed>>, global_classes_imported: int}
     */
    public function importTemplate(string $json): array
    {
        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            throw new InvalidArgumentException('Invalid template JSON payload.');
        }

        if (array_key_exists('format', $decoded) && $decoded['format'] !== 'cms-template-v1') {
            throw new InvalidArgumentException('Unsupported template format.');
        }

        $template = is_array($decoded['template'] ?? null) ? $decoded['template'] : $decoded;
        $document = is_array($decoded['document'] ?? null) ? $decoded['document'] : [];
        $rawBlocks = $document['blocks'] ?? $decoded['blocks'] ?? null;

        if (! is_array($rawBlocks) || $rawBlocks === []) {
            throw new InvalidArgumentException('Template must contain at least one block.');
        }

        $blocks = [];
        foreach ($rawBlocks as $index => $block) {
            if (! is_array($block) || ! is_string($block['type'] ?? null) || $block['type'] === '') {
                throw new InvalidArgumentException("Template block at index {$index} is invalid.");
            }

            $blocks[] = $this->sanitizeBlockRecursive($block);
        }

        $schemaVersion = is_int($document['schema_version'] ?? null)
            ? $document['schema_version']
            : DocumentSchema::CURRENT_VERSION;

        $validated = $this->schema->validate([
            'schema_version' => $schemaVersion,
            'blocks' => $blocks,
        ]);

        $importedClasses = 0;
        if (is_array($decoded['global_classes'] ?? null) && $decoded['global_classes'] !== []) {
            $result = $this->importGlobalClassDefinitions($decoded['global_classes'], 'skip');
            $importedClasses = $result['imported'];
        }

        $name = $this->plainText((string) ($template['name'] ?? ''));
        if ($name === '') {
            $name = 'Imported Template';
        }

        $description = isset($template['description'])
            ? $this->plainText((string) $template['description'])
            : null;

        return [
            'name' => mb_substr($name, 0, 120),
            'description' => $description !== null && $description !== '' ? mb_substr($description, 0, 500) : null,
            'category' => $this->normalizeCategory((string) ($template['category'] ?? PageTemplate::CATEGORY_SECTION)),
            'schema_version' => $validated['schema_version'],
            'blocks' => $validated['blocks'],
            'global_classes_imported' => $importedClasses,
        ];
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

        return $this->importGlobalClassDefinitions($items, $conflictMode);
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array{imported: int, skipped: int}
     */
    private function importGlobalClassDefinitions(array $items, string $conflictMode = 'skip'): array
    {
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
        unset($block['locks'], $block['preset_id'], $block['sync_mode']);

        $block['data'] = $this->sanitizeDataRecursive(
            is_array($block['data'] ?? null) ? $block['data'] : []
        );

        return $block;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sanitizeDataRecursive(array $data): array
    {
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
            $data['blocks'] = $this->sanitizeNestedBlocks($data['blocks']);
        }

        foreach (['columns', 'tabs', 'items', 'slides'] as $collectionKey) {
            if (! isset($data[$collectionKey]) || ! is_array($data[$collectionKey])) {
                continue;
            }

            foreach ($data[$collectionKey] as $containerIndex => $container) {
                if (is_array($container) && isset($container['blocks']) && is_array($container['blocks'])) {
                    $data[$collectionKey][$containerIndex]['blocks'] = $this->sanitizeNestedBlocks($container['blocks']);
                }
            }
        }

        return $data;
    }

    /**
     * @param  array<int, mixed>  $blocks
     * @return array<int, array<string, mixed>>
     */
    private function sanitizeNestedBlocks(array $blocks): array
    {
        $cleaned = [];

        foreach ($blocks as $child) {
            if (! is_array($child) || empty($child['type'])) {
                continue;
            }

            $cleaned[] = $this->sanitizeBlockRecursive($child);
        }

        return $cleaned;
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<int, array{name: string, slug: string, category: ?string, styles: array<string, mixed>}>
     */
    private function referencedGlobalClasses(array $blocks): array
    {
        $slugs = [];
        $this->collectGlobalClassSlugs($blocks, $slugs);

        if ($slugs === []) {
            return [];
        }

        return GlobalClass::query()
            ->whereIn('slug', array_keys($slugs))
            ->orderBy('name')
            ->get(['name', 'slug', 'category', 'styles'])
            ->map(fn (GlobalClass $class): array => [
                'name' => $class->name,
                'slug' => $class->slug,
                'category' => $class->category,
                'styles' => is_array($class->styles) ? $class->styles : [],
            ])
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @param  array<string, true>  $slugs
     */
    private function collectGlobalClassSlugs(array $blocks, array &$slugs): void
    {
        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            foreach ([$block['global_classes'] ?? null, $block['data']['global_classes'] ?? null] as $classes) {
                if (! is_array($classes)) {
                    continue;
                }

                foreach ($classes as $slug) {
                    if (is_string($slug) && $slug !== '') {
                        $slugs[$slug] = true;
                    }
                }
            }

            $data = is_array($block['data'] ?? null) ? $block['data'] : [];

            $nested = [];
            if (isset($data['blocks']) && is_array($data['blocks'])) {
                $nested[] = $data['blocks'];
            }

            foreach (['columns', 'tabs', 'items', 'slides'] as $collectionKey) {
                if (! is_array($data[$collectionKey] ?? null)) {
                    continue;
                }

                foreach ($data[$collectionKey] as $container) {
                    if (is_array($container) && is_array($container['blocks'] ?? null)) {
                        $nested[] = $container['blocks'];
                    }
                }
            }

            foreach ($nested as $nestedBlocks) {
                $this->collectGlobalClassSlugs($nestedBlocks, $slugs);
            }
        }
    }

    private function plainText(string $value): string
    {
        $withoutCode = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $value) ?? '';

        return trim(strip_tags($withoutCode));
    }

    private function normalizeCategory(string $category): string
    {
        $category = Str::lower(trim($category));

        return in_array($category, PageTemplate::CATEGORIES, true)
            ? $category
            : PageTemplate::CATEGORY_SECTION;
    }
}
