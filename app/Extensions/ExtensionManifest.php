<?php

namespace App\Extensions;

use App\Extensions\Exceptions\InvalidManifestException;

final class ExtensionManifest
{
    public const REQUIRED_KEYS = [
        'name',
        'slug',
        'type',
        'version',
        'requires',
        'dependencies',
        'entry_points',
        'preview',
        'permissions',
        'integrity',
    ];

    public const ALLOWED_TYPES = ['theme', 'module', 'block_pack'];

    /**
     * @param  array<string, mixed>  $requires
     * @param  array<string, string>  $dependencies
     * @param  array<string, mixed>  $entryPoints
     * @param  array<string, mixed>  $preview
     * @param  array<int, string>  $permissions
     * @param  array<string, mixed>  $integrity
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $name,
        public readonly string $slug,
        public readonly string $type,
        public readonly string $version,
        public readonly array $requires,
        public readonly array $dependencies,
        public readonly array $entryPoints,
        public readonly array $preview,
        public readonly array $permissions,
        public readonly array $integrity,
        public readonly array $raw = [],
    ) {}

    public static function fromJson(string $json): self
    {
        try {
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new InvalidManifestException('Invalid manifest JSON: '.$e->getMessage(), 0, $e);
        }

        if (! is_array($decoded)) {
            throw new InvalidManifestException('Manifest JSON must decode to an object.');
        }

        return self::fromArray($decoded);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        foreach (self::REQUIRED_KEYS as $key) {
            if (! array_key_exists($key, $data)) {
                throw new InvalidManifestException("Manifest is missing required field: {$key}.");
            }
        }

        if (! is_string($data['name']) || trim($data['name']) === '') {
            throw new InvalidManifestException('Manifest "name" must be a non-empty string.');
        }

        if (! is_string($data['slug']) || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $data['slug'])) {
            throw new InvalidManifestException('Manifest "slug" must be a lowercase kebab-case identifier.');
        }

        if (! is_string($data['type']) || ! in_array($data['type'], self::ALLOWED_TYPES, true)) {
            throw new InvalidManifestException('Manifest "type" must be one of: '.implode(', ', self::ALLOWED_TYPES).'.');
        }

        if (! is_string($data['version']) || ! preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/', $data['version'])) {
            throw new InvalidManifestException('Manifest "version" must be a valid SemVer string (e.g. 1.0.0).');
        }

        foreach (['requires', 'dependencies', 'entry_points', 'preview', 'permissions', 'integrity'] as $arrayKey) {
            if (! is_array($data[$arrayKey])) {
                throw new InvalidManifestException("Manifest \"{$arrayKey}\" must be an object or array.");
            }
        }

        return new self(
            name: $data['name'],
            slug: $data['slug'],
            type: $data['type'],
            version: $data['version'],
            requires: $data['requires'],
            dependencies: $data['dependencies'],
            entryPoints: $data['entry_points'],
            preview: $data['preview'],
            permissions: array_values($data['permissions']),
            integrity: $data['integrity'],
            raw: $data,
        );
    }
}
