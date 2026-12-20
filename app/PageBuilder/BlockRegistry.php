<?php

namespace App\PageBuilder;

use InvalidArgumentException;

class BlockRegistry
{
    /**
     * @var array<string, BlockDefinition>
     */
    private array $blocks = [];

    public function register(BlockDefinition $definition, bool $overwrite = false): void
    {
        $type = $definition->type();

        if (! $overwrite && isset($this->blocks[$type])) {
            throw new InvalidArgumentException(sprintf(
                'Block type "%s" is already registered.',
                $type,
            ));
        }

        $this->blocks[$type] = $definition;
    }

    public function get(string $type): ?BlockDefinition
    {
        return $this->blocks[$type] ?? null;
    }

    public function has(string $type): bool
    {
        return isset($this->blocks[$type]);
    }

    /**
     * @return array<string, BlockDefinition>
     */
    public function all(): array
    {
        return $this->blocks;
    }
}
