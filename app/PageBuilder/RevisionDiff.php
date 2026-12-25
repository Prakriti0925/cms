<?php

namespace App\PageBuilder;

use Illuminate\Support\Str;

class RevisionDiff
{
    public function __construct(private readonly BlockRegistry $registry) {}

    /**
     * Compare a revision payload against the current working payload.
     *
     * @param  array{title?: string, metadata?: array<string, mixed>, document?: array<string, mixed>}  $from
     * @param  array{title?: string, metadata?: array<string, mixed>, document?: array<string, mixed>}  $to
     * @return array<string, mixed>
     */
    public function compare(array $from, array $to): array
    {
        $fromDocument = $this->document($from['document'] ?? []);
        $toDocument = $this->document($to['document'] ?? []);

        $fromBlocks = $this->keyBlocks($fromDocument['blocks']);
        $toBlocks = $this->keyBlocks($toDocument['blocks']);

        $images = [];
        $summary = [
            'added' => 0,
            'removed' => 0,
            'changed' => 0,
            'moved' => 0,
            'unchanged' => 0,
            'metadata_changed' => 0,
            'title_changed' => 0,
        ];

        foreach ($toBlocks as $key => $entry) {
            $toIndex = $entry['index'];
            $toBlock = $entry['block'];

            if (! isset($fromBlocks[$key])) {
                $summary['added']++;
                $images[] = $this->blockRow(
                    $key,
                    'added',
                    null,
                    $toBlock,
                    $toIndex,
                    $this->blockLabel($toBlock),
                );

                continue;
            }

            $fromIndex = $fromBlocks[$key]['index'];
            $fromBlock = $fromBlocks[$key]['block'];
            $fields = $this->fieldDiff($fromBlock, $toBlock);
            $moved = $fromIndex !== $toIndex;

            if ($fields !== []) {
                $summary['changed']++;
                $status = 'changed';
            } elseif ($moved) {
                $summary['moved']++;
                $status = 'moved';
            } else {
                $summary['unchanged']++;

                continue;
            }

            $images[] = $this->blockRow(
                $key,
                $status,
                $fromIndex,
                $toBlock,
                $toIndex,
                $this->blockLabel($toBlock),
                $fields,
            );
        }

        foreach ($fromBlocks as $key => $entry) {
            if (isset($toBlocks[$key])) {
                continue;
            }

            $summary['removed']++;
            $images[] = $this->blockRow(
                $key,
                'removed',
                $entry['index'],
                null,
                null,
                $this->blockLabel($entry['block']),
            );
        }

        $titleChanged = (string) ($from['title'] ?? '') !== (string) ($to['title'] ?? '');

        if ($titleChanged) {
            $summary['title_changed'] = 1;
        }

        $metadata = $this->metadataDiff($from['metadata'] ?? [], $to['metadata'] ?? []);
        $summary['metadata_changed'] = count($metadata);

        return [
            'title' => [
                'changed' => $titleChanged,
                'from' => $this->display($from['title'] ?? ''),
                'to' => $this->display($to['title'] ?? ''),
            ],
            'metadata' => $metadata,
            'blocks' => $images,
            'summary' => $summary,
        ];
    }

    /**
     * @param  mixed  $document
     * @return array{schema_version: int, blocks: array<int, array<string, mixed>>}
     */
    private function document(mixed $document): array
    {
        $document = is_array($document) ? $document : [];

        return [
            'schema_version' => isset($document['schema_version']) && is_int($document['schema_version'])
                ? $document['schema_version']
                : DocumentSchema::CURRENT_VERSION,
            'blocks' => is_array($document['blocks'] ?? null) ? array_values($document['blocks']) : [],
        ];
    }

    /**
     * @param  array<int, mixed>  $blocks
     * @return array<string, array{index: int, block: array<string, mixed>}>
     */
    private function keyBlocks(array $blocks): array
    {
        $keyed = [];
        $occurrences = [];

        foreach ($blocks as $index => $block) {
            if (! is_array($block)) {
                continue;
            }

            $id = is_string($block['id'] ?? null) ? $block['id'] : '';
            $baseKey = $id !== '' ? 'id:'.$id : 'index:'.$index;
            $occurrences[$baseKey] = ($occurrences[$baseKey] ?? 0) + 1;
            $key = $occurrences[$baseKey] > 1 ? $baseKey.'#'.$occurrences[$baseKey] : $baseKey;

            $keyed[$key] = ['index' => $index, 'block' => $block];
        }

        return $keyed;
    }

    /**
     * @param  array<string, mixed>  $from
     * @param  array<string, mixed>  $to
     * @return array<int, array{key: string, label: string, from: string, to: string}>
     */
    private function fieldDiff(array $from, array $to): array
    {
        $fields = [];
        $fromType = (string) ($from['type'] ?? '');
        $toType = (string) ($to['type'] ?? '');
        $fromSchema = (int) ($from['schema_version'] ?? 1);
        $toSchema = (int) ($to['schema_version'] ?? 1);

        if ($fromType !== $toType) {
            $fields[] = [
                'key' => 'type',
                'label' => 'Block type',
                'from' => $this->display($fromType),
                'to' => $this->display($toType),
            ];
        }

        if ($fromSchema !== $toSchema) {
            $fields[] = [
                'key' => 'schema_version',
                'label' => 'Schema version',
                'from' => (string) $fromSchema,
                'to' => (string) $toSchema,
            ];
        }

        $fromData = is_array($from['data'] ?? null) ? $from['data'] : [];
        $toData = is_array($to['data'] ?? null) ? $to['data'] : [];
        $labels = $this->fieldLabels($toType !== '' ? $toType : $fromType);

        foreach (array_unique([...array_keys($fromData), ...array_keys($toData)]) as $key) {
            $fromValue = $fromData[$key] ?? null;
            $toValue = $toData[$key] ?? null;

            if ($this->valuesEqual($fromValue, $toValue)) {
                continue;
            }

            $fields[] = [
                'key' => (string) $key,
                'label' => $labels[$key] ?? Str::headline((string) $key),
                'from' => $this->display($fromValue),
                'to' => $this->display($toValue),
            ];
        }

        return $fields;
    }

    /**
     * @return array<string, string>
     */
    private function fieldLabels(string $type): array
    {
        $definition = $this->registry->get($type);

        if ($definition === null) {
            return [];
        }

        $labels = [];

        foreach ($definition->inspectorFields() as $field) {
            if (is_array($field) && is_string($field['name'] ?? null)) {
                $labels[$field['name']] = (string) ($field['label'] ?? Str::headline($field['name']));
            }
        }

        return $labels;
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function blockLabel(array $block): string
    {
        $data = is_array($block['data'] ?? null) ? $block['data'] : [];

        foreach (['heading', 'title', 'label', 'eyebrow', 'caption', 'quote'] as $key) {
            if (isset($data[$key]) && is_string($data[$key]) && trim($data[$key]) !== '') {
                return Str::limit(trim(strip_tags($data[$key])), 52);
            }
        }

        $type = (string) ($block['type'] ?? 'block');

        return Str::headline($type);
    }

    /**
     * @param  array<string, mixed>|null  $fromBlock
     * @param  array<string, mixed>|null  $toBlock
     * @param  array<int, array{key: string, label: string, from: string, to: string}>  $fields
     * @return array<string, mixed>
     */
    private function blockRow(
        string $key,
        string $status,
        ?int $fromIndex,
        ?array $toBlock,
        ?int $toIndex,
        string $label,
        array $fields = [],
    ): array {
        $block = $toBlock ?? [];

        return [
            'key' => $key,
            'status' => $status,
            'label' => $label,
            'type' => (string) ($block['type'] ?? ''),
            'from_index' => $fromIndex,
            'to_index' => $toIndex,
            'fields' => $fields,
        ];
    }

    /**
     * @param  array<string, mixed>  $from
     * @param  array<string, mixed>  $to
     * @return array<int, array{key: string, label: string, from: string, to: string}>
     */
    private function metadataDiff(array $from, array $to): array
    {
        $labels = [
            'slug' => 'URL slug',
            'meta_title' => 'Meta title',
            'meta_description' => 'Meta description',
            'hide_header' => 'Hide header',
            'hide_footer' => 'Hide footer',
            'hide_announcement_bar' => 'Hide announcement bar',
            'published_at' => 'Publish date',
        ];

        $changes = [];

        foreach ($labels as $key => $label) {
            $fromValue = $from[$key] ?? null;
            $toValue = $to[$key] ?? null;

            if ($this->valuesEqual($fromValue, $toValue)) {
                continue;
            }

            $changes[] = [
                'key' => $key,
                'label' => $label,
                'from' => $this->display($fromValue),
                'to' => $this->display($toValue),
            ];
        }

        return $changes;
    }

    private function valuesEqual(mixed $a, mixed $b): bool
    {
        return $this->normalizeValue($a) === $this->normalizeValue($b);
    }

    private function normalizeValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return $this->normalizeArray($value);
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return $value === null ? null : (string) $value;
    }

    /**
     * @param  array<mixed>  $value
     * @return array<mixed>
     */
    private function normalizeArray(array $value): array
    {
        $normalized = [];

        foreach ($value as $key => $item) {
            $normalized[$key] = $this->normalizeValue($item);
        }

        return $normalized;
    }

    /**
     * Produce a short, safe value preview for the comparison UI.
     */
    private function display(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'On' : 'Off';
        }

        if (is_array($value)) {
            $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return Str::limit($encoded === false ? '[complex value]' : $encoded, 160);
        }

        $string = trim(strip_tags((string) $value));

        if ($string === '') {
            return '—';
        }

        return Str::limit($string, 160);
    }
}
