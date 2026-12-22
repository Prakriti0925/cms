<?php

namespace App\PageBuilder;

use App\PageBuilder\Models\BlockPreset;

class PresetSnapshotter
{
    /**
     * Preserve document.schema_version and snapshot detached preset data into the block payload on save.
     *
     * @param  array<string, mixed>  $document
     * @return array{schema_version: int, blocks: array<int, array<string, mixed>>}
     */
    public function snapshotDocument(array $document, int $fallbackSchemaVersion = DocumentSchema::CURRENT_VERSION): array
    {
        $schemaVersion = isset($document['schema_version']) && is_int($document['schema_version'])
            ? $document['schema_version']
            : $fallbackSchemaVersion;

        $blocks = is_array($document['blocks'] ?? null) ? $document['blocks'] : [];
        $processed = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $data = is_array($block['data'] ?? null) ? $block['data'] : [];
            $presetId = $block['preset_id'] ?? ($data['preset_id'] ?? null);
            $syncMode = (string) ($block['sync_mode'] ?? ($data['sync_mode'] ?? BlockPreset::SYNC_DETACHED));

            if ($presetId !== null && $syncMode === BlockPreset::SYNC_DETACHED) {
                $preset = BlockPreset::query()->find($presetId);
                if ($preset !== null) {
                    $block['type'] = $preset->block_type;
                    $block['schema_version'] = $preset->schema_version;
                    $block['preset_id'] = $preset->id;
                    $block['sync_mode'] = BlockPreset::SYNC_DETACHED;
                    $block['data'] = is_array($preset->data) ? $preset->data : [];
                }
            } elseif ($presetId !== null && $syncMode === BlockPreset::SYNC_LINKED) {
                $preset = BlockPreset::query()->find($presetId);
                if ($preset !== null) {
                    $block['type'] = $preset->block_type;
                    $block['schema_version'] = $preset->schema_version;
                    $block['preset_id'] = $preset->id;
                    $block['sync_mode'] = BlockPreset::SYNC_LINKED;
                }
            }

            $processed[] = $block;
        }

        return [
            'schema_version' => $schemaVersion,
            'blocks' => $processed,
        ];
    }
}
