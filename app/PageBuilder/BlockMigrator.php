<?php

namespace App\PageBuilder;

use App\PageBuilder\Exceptions\InvalidDocumentSchemaException;

class BlockMigrator
{
    /**
     * @var array<string, array<int, callable(array<string, mixed>): array<string, mixed>>>
     */
    private array $migrations = [];

    /**
     * Register a migration callback that upgrades a block from $fromVersion to $fromVersion + 1.
     *
     * @param  callable(array<string, mixed>): array<string, mixed>  $migrator
     */
    public function register(string $blockType, int $fromVersion, callable $migrator): void
    {
        $this->migrations[$blockType][$fromVersion] = $migrator;
    }

    /**
     * Upgrade block payload data to match the definition's current schema version.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function migrate(BlockDefinition $definition, array $data, int $currentVersion): array
    {
        $targetVersion = $definition->schemaVersion();

        if ($currentVersion > $targetVersion) {
            throw new InvalidDocumentSchemaException(sprintf(
                'Block "%s" schema version %d is newer than supported version %d.',
                $definition->type(),
                $currentVersion,
                $targetVersion,
            ));
        }

        $version = $currentVersion;
        $migrated = $data;

        while ($version < $targetVersion) {
            $step = $this->migrations[$definition->type()][$version] ?? null;

            if ($step === null) {
                throw new InvalidDocumentSchemaException(sprintf(
                    'Missing block migration for "%s" from schema version %d to %d.',
                    $definition->type(),
                    $version,
                    $version + 1,
                ));
            }

            $migrated = $step($migrated);
            $version++;
        }

        return $definition->normalize($migrated);
    }
}
