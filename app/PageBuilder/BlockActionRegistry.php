<?php

namespace App\PageBuilder;

use InvalidArgumentException;

class BlockActionRegistry
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $actions = [];

    /**
     * Register a contextual block toolbar action (e.g., from an extension or AI pack).
     *
     * @param  array{label: string, icon?: string, appliesToTypes?: array<int, string>, event?: string, permission?: ?string}  $action
     */
    public function register(string $key, array $action, bool $overwrite = false): void
    {
        if (! $overwrite && isset($this->actions[$key])) {
            throw new InvalidArgumentException("Block action \"{$key}\" is already registered.");
        }

        $this->actions[$key] = [
            'key' => $key,
            'label' => (string) ($action['label'] ?? $key),
            'icon' => (string) ($action['icon'] ?? 'heroicon-o-sparkles'),
            'appliesToTypes' => is_array($action['appliesToTypes'] ?? null) ? array_values($action['appliesToTypes']) : [],
            'event' => (string) ($action['event'] ?? $key),
            'permission' => $action['permission'] ?? null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forBlockType(string $blockType): array
    {
        return array_values(array_filter(
            $this->actions,
            fn (array $action): bool => $action['appliesToTypes'] === [] || in_array($blockType, $action['appliesToTypes'], true),
        ));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->actions;
    }
}
