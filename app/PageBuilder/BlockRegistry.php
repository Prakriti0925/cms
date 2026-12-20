<?php

namespace App\PageBuilder;

class BlockRegistry
{
    /**
     * @var array<string, BlockDefinition>
     */
    private array $blocks = [];

    public function register(BlockDefinition $definition): void
    {
        $this->blocks[$definition->type()] = $definition;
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
