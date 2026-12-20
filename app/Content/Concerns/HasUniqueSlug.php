<?php

namespace App\Content\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

trait HasUniqueSlug
{
    public static function bootHasUniqueSlug(): void
    {
        static::saving(function (Model $model): void {
            $slugColumn = $model->getSlugColumn();
            $sourceColumn = $model->getSlugSourceColumn();

            $rawSlug = (string) ($model->getAttribute($slugColumn) ?: $model->getAttribute($sourceColumn));
            $baseSlug = Str::slug($rawSlug);

            if ($baseSlug === '') {
                $baseSlug = 'item';
            }

            if ($model->exists && ! $model->isDirty($slugColumn) && $model->getAttribute($slugColumn)) {
                return;
            }

            $model->setAttribute($slugColumn, static::resolveUniqueSlug($baseSlug, $model->getKey(), $slugColumn));
        });
    }

    public static function resolveUniqueSlug(string $baseSlug, mixed $ignoreKey = null, string $slugColumn = 'slug'): string
    {
        $candidate = $baseSlug;
        $suffix = 2;

        while (static::slugExists($candidate, $ignoreKey, $slugColumn)) {
            $candidate = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    protected static function slugExists(string $slug, mixed $ignoreKey = null, string $slugColumn = 'slug'): bool
    {
        $query = static::query();

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            $query->withTrashed();
        }

        $query->where($slugColumn, $slug);

        if ($ignoreKey !== null) {
            $keyName = (new static)->getKeyName();
            $query->where($keyName, '!=', $ignoreKey);
        }

        return $query->exists();
    }

    public function getSlugColumn(): string
    {
        return 'slug';
    }

    public function getSlugSourceColumn(): string
    {
        return 'title';
    }
}
