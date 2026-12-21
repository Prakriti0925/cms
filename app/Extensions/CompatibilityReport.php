<?php

namespace App\Extensions;

final class CompatibilityReport
{
    /**
     * @param  array<int, string>  $errors
     */
    public function __construct(
        public readonly bool $compatible,
        public readonly array $errors = [],
    ) {}

    public static function pass(): self
    {
        return new self(true, []);
    }

    /**
     * @param  array<int, string>  $errors
     */
    public static function fail(array $errors): self
    {
        return new self(false, array_values($errors));
    }
}
