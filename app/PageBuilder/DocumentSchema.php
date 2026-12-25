<?php

namespace App\PageBuilder;

use App\PageBuilder\Exceptions\InvalidDocumentSchemaException;

class DocumentSchema
{
    public const CURRENT_VERSION = 1;

    public function __construct(private readonly BlockRegistry $registry) {}

    /**
     * Validate document structure, versions, and the values declared by each
     * registered block's inspector fields. Unknown block types are preserved
     * so older content can still render through the missing-block fallback.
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
            $this->validateBlock($block, "blocks[{$index}]");
        }

        return [
            'schema_version' => $version,
            'blocks' => array_values($blocks),
        ];
    }

    /**
     * @param  mixed  $block
     */
    private function validateBlock(mixed $block, string $path): void
    {
        if (! is_array($block) || ! isset($block['type']) || ! is_string($block['type'])) {
            throw new InvalidDocumentSchemaException(sprintf(
                'Block at %s must be an array with a string "type".',
                $path,
            ));
        }

        $type = $block['type'];
        $blockVersion = $block['schema_version'] ?? 1;

        if (! is_int($blockVersion) || $blockVersion < 1) {
            throw new InvalidDocumentSchemaException(sprintf(
                'Block "%s" at %s has an invalid schema_version.',
                $type,
                $path,
            ));
        }

        $definition = $this->registry->get($type);

        if ($definition === null) {
            return;
        }

        $data = $block['data'] ?? [];

        if (! is_array($data)) {
            throw new InvalidDocumentSchemaException(sprintf(
                'Block "%s" at %s has a non-array "data" field.',
                $type,
                $path,
            ));
        }

        foreach ($definition->inspectorFields() as $field) {
            if (! is_array($field) || ! isset($field['name']) || ! is_string($field['name'])) {
                continue;
            }

            $name = $field['name'];

            if (! array_key_exists($name, $data)) {
                if (($field['required'] ?? false) === true) {
                    throw new InvalidDocumentSchemaException(sprintf(
                        'Block "%s" at %s is missing required field "%s".',
                        $type,
                        $path,
                        $name,
                    ));
                }

                continue;
            }

            $this->validateField($field, $data[$name], "{$path}.data.{$name}");
        }

        $this->validateNestedBlocks($type, $data, "{$path}.data");
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function validateField(array $field, mixed $value, string $path): void
    {
        $fieldType = is_string($field['type'] ?? null) ? $field['type'] : 'text';
        $required = ($field['required'] ?? false) === true;

        if ($this->isEmptyValue($value, $fieldType)) {
            if ($required) {
                throw new InvalidDocumentSchemaException(sprintf('Field %s is required.', $path));
            }

            return;
        }

        switch ($fieldType) {
            case 'text':
            case 'textarea':
            case 'url':
            case 'media':
                $this->assertStringLike($value, $fieldType, $path);
                break;

            case 'richtext':
                if (! is_string($value) && ! is_array($value)) {
                    throw $this->invalidType($fieldType, $path);
                }
                break;

            case 'select':
                $this->assertSelect($field, $value, $path);
                break;

            case 'toggle':
                $this->assertToggle($value, $path);
                break;

            case 'number':
                $this->assertNumber($field, $value, $path);
                break;

            case 'repeater':
                $this->assertRepeater($field, $value, $path);
                break;

            default:
                // Unknown inspector field types are left intact for forward compatibility.
                break;
        }

        if (is_string($value) && isset($field['maxLength']) && is_numeric($field['maxLength'])) {
            if (mb_strlen($value) > (int) $field['maxLength']) {
                throw new InvalidDocumentSchemaException(sprintf(
                    'Field %s must not be longer than %d characters.',
                    $path,
                    (int) $field['maxLength'],
                ));
            }
        }

        if (is_string($value) && isset($field['minLength']) && is_numeric($field['minLength'])) {
            if (mb_strlen($value) < (int) $field['minLength']) {
                throw new InvalidDocumentSchemaException(sprintf(
                    'Field %s must be at least %d characters long.',
                    $path,
                    (int) $field['minLength'],
                ));
            }
        }
    }

    private function isEmptyValue(mixed $value, string $fieldType): bool
    {
        if ($value === null) {
            return true;
        }

        if (is_string($value)) {
            return trim($value) === '';
        }

        if (is_array($value)) {
            return $value === [];
        }

        return false;
    }

    private function assertStringLike(mixed $value, string $fieldType, string $path): void
    {
        if (is_string($value) || is_int($value) || is_float($value)) {
            return;
        }

        throw $this->invalidType($fieldType, $path);
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function assertSelect(array $field, mixed $value, string $path): void
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            throw $this->invalidType('select', $path);
        }

        $options = $field['options'] ?? null;

        if (! is_array($options)) {
            return;
        }

        $allowed = array_map(static fn (mixed $key): string => (string) $key, array_keys($options));
        $normalize = static fn (string $option): string => strtolower(str_replace(['-', ' '], '_', $option));

        // Older content used human-readable option values such as "50-50"
        // where newer inspector schemas declare "50_50". Keep those legacy
        // values renderable instead of rejecting the whole document.
        $normalizedAllowed = array_map($normalize, $allowed);

        if (! in_array($normalize((string) $value), $normalizedAllowed, true)) {
            throw new InvalidDocumentSchemaException(sprintf(
                'Field %s must be one of: %s.',
                $path,
                implode(', ', $allowed),
            ));
        }
    }

    private function assertToggle(mixed $value, string $path): void
    {
        if (is_bool($value) || $value === 0 || $value === 1) {
            return;
        }

        if (is_string($value) && in_array(strtolower($value), ['0', '1', 'true', 'false', 'on', 'off', 'yes', 'no'], true)) {
            return;
        }

        throw new InvalidDocumentSchemaException(sprintf('Field %s must be a boolean value.', $path));
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function assertNumber(array $field, mixed $value, string $path): void
    {
        if (! is_numeric($value)) {
            throw new InvalidDocumentSchemaException(sprintf('Field %s must be a number.', $path));
        }

        $number = (float) $value;

        if (isset($field['min']) && is_numeric($field['min']) && $number < (float) $field['min']) {
            throw new InvalidDocumentSchemaException(sprintf(
                'Field %s must be at least %s.',
                $path,
                (string) $field['min'],
            ));
        }

        if (isset($field['max']) && is_numeric($field['max']) && $number > (float) $field['max']) {
            throw new InvalidDocumentSchemaException(sprintf(
                'Field %s must not be greater than %s.',
                $path,
                (string) $field['max'],
            ));
        }
    }

    /**
     * Repeaters accept legacy scalar rows (for example a plain list of items)
     * as well as structured rows declared by an optional schema.
     *
     * @param  array<string, mixed>  $field
     */
    private function assertRepeater(array $field, mixed $value, string $path): void
    {
        if (! is_array($value)) {
            throw $this->invalidType('repeater', $path);
        }

        $schema = is_array($field['schema'] ?? null) ? $field['schema'] : [];

        if ($schema === []) {
            return;
        }

        foreach ($value as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            foreach ($schema as $child) {
                if (! is_array($child) || ! isset($child['name']) || ! is_string($child['name'])) {
                    continue;
                }

                $name = $child['name'];

                if (! array_key_exists($name, $row)) {
                    if (($child['required'] ?? false) === true) {
                        throw new InvalidDocumentSchemaException(sprintf(
                            'Repeater row %s[%s] is missing required field "%s".',
                            $path,
                            (string) $index,
                            $name,
                        ));
                    }

                    continue;
                }

                $this->validateField($child, $row[$name], "{$path}[{$index}].{$name}");
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateNestedBlocks(string $type, array $data, string $path): void
    {
        $directContainers = ['flexbox', 'grid', 'div_block', 'callout'];

        if (in_array($type, $directContainers, true)) {
            $this->validateBlockList($data['blocks'] ?? null, "{$path}.blocks");
        }

        $collectionKey = match ($type) {
            'columns' => 'columns',
            'tabs' => 'tabs',
            'accordion' => 'items',
            'carousel' => 'slides',
            default => null,
        };

        if ($collectionKey === null || ! is_array($data[$collectionKey] ?? null)) {
            return;
        }

        foreach ($data[$collectionKey] as $index => $container) {
            if (! is_array($container) || ! array_key_exists('blocks', $container)) {
                continue;
            }

            $this->validateBlockList($container['blocks'], "{$path}.{$collectionKey}[{$index}].blocks");
        }
    }

    private function validateBlockList(mixed $blocks, string $path): void
    {
        if ($blocks === null) {
            return;
        }

        if (! is_array($blocks)) {
            throw new InvalidDocumentSchemaException(sprintf('Field %s must be an array of blocks.', $path));
        }

        foreach ($blocks as $index => $block) {
            $this->validateBlock($block, "{$path}[{$index}]");
        }
    }

    private function invalidType(string $fieldType, string $path): InvalidDocumentSchemaException
    {
        return new InvalidDocumentSchemaException(sprintf(
            'Field %s does not match inspector type "%s".',
            $path,
            $fieldType,
        ));
    }
}
