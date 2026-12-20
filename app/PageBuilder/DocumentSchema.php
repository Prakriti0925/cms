<?php

namespace App\PageBuilder;

use App\PageBuilder\Exceptions\InvalidDocumentSchemaException;

class DocumentSchema
{
    public const CURRENT_VERSION = 1;

    /**
     * Validate document structure and version compatibility.
     *
     * @param  array<string, mixed>  $document
     * @return array{schema_version: int, blocks: array<int, array<string, mixed>>}
     */
    public function validate(array $document): array
    {
        $version = $document['schema_version'] ?? self::CURRENT_VERSION;

        if (! is_int($version) || $version < 1 || $version > self::CURRENT_VERSION) {
            throw new InvalidDocumentSchemaException(sprintf(
                'Unsupported document schema version: %s (supported: 1..%d).',
                var_export($version, true),
                self::CURRENT_VERSION,
            ));
        }

        $blocks = $document['blocks'] ?? [];

        if (! is_array($blocks)) {
            throw new InvalidDocumentSchemaException('Document "blocks" field must be an array.');
        }

        foreach ($blocks as $index => $block) {
            if (! is_array($block) || ! isset($block['type']) || ! is_string($block['type'])) {
                throw new InvalidDocumentSchemaException(sprintf(
                    'Block at index %d must be an array with a string "type".',
                    $index,
                ));
            }

            $blockVersion = $block['schema_version'] ?? 1;

            if (! is_int($blockVersion) || $blockVersion < 1) {
                throw new InvalidDocumentSchemaException(sprintf(
                    'Block "%s" at index %d has an invalid schema_version.',
                    $block['type'],
                    $index,
                ));
            }
        }

        return [
            'schema_version' => $version,
            'blocks' => array_values($blocks),
        ];
    }
}
