<?php

namespace App\PageBuilder;

abstract class BlockDefinition
{
    abstract public function type(): string;

    abstract public function label(): string;

    abstract public function view(): string;

    public function category(): string
    {
        return 'General';
    }

    public function icon(): string
    {
        return '□';
    }

    /**
     * @return array<int, string>
     */
    public function keywords(): array
    {
        return [];
    }

    /**
     * Declarative inspector field definitions for both VisualPageBuilder and BlockPresetForm.
     *
     * @return array<int, array<string, mixed>>
     */
    public function inspectorFields(): array
    {
        return [];
    }

    public function schemaVersion(): int
    {
        return 1;
    }

    public function isCompatible(?string $cmsVersion = null, ?string $themeVersion = null): bool
    {
        return true;
    }

    /**
     * Optional Marketplace product slug required to render this block (null for free core blocks).
     */
    public function requiresProduct(): ?string
    {
        return null;
    }

    /**
     * Optional per-block CSS/JS asset manifest (app-relative paths only).
     *
     * @return array{css?: array<int, string>, js?: array<int, string>}
     */
    public function assets(): array
    {
        return [];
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
        return $this->mergeDefaults($this->defaultData(), $data);
    }

    /**
     * Recursively merge associative defaults while replacing indexed lists wholesale.
     *
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mergeDefaults(array $defaults, array $data): array
    {
        $result = $defaults;

        foreach ($data as $key => $value) {
            if (
                is_array($value)
                && isset($result[$key])
                && is_array($result[$key])
                && ! array_is_list($value)
                && ! array_is_list($result[$key])
            ) {
                $result[$key] = $this->mergeDefaults($result[$key], $value);
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }
}
