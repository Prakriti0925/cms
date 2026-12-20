<?php

namespace App\PageBuilder;

abstract class BlockDefinition
{
    abstract public function type(): string;

    abstract public function label(): string;

    abstract public function view(): string;

    public function schemaVersion(): int
    {
        return 1;
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultData(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function normalize(array $data): array
    {
        return array_replace_recursive($this->defaultData(), $data);
    }
}
