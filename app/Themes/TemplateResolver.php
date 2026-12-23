<?php

namespace App\Themes;

use App\Themes\Models\TemplateAssignment;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TemplateResolver
{
    /**
     * Resolve the highest-precedence TemplateAssignment for a region:
     * 1. Exact target match (scope + target_id)
     * 2. Slug pattern match (wildcard)
     * 3. Scope default (scope with null target_id & null slug_pattern)
     * 4. Global default (scope = 'global')
     * 5. Null (fallback to theme default layout slot)
     */
    public function resolve(
        string $location,
        string $scope = 'global',
        ?int $targetId = null,
        ?string $slug = null,
        ?string $themeSlug = null,
    ): ?TemplateAssignment {
        if (! Schema::hasTable('template_assignments')) {
            return null;
        }

        $candidates = TemplateAssignment::query()
            ->where('location', $location)
            ->where('is_active', true)
            ->when($themeSlug !== null, function ($q) use ($themeSlug): void {
                $q->where(function ($inner) use ($themeSlug): void {
                    $inner->whereNull('theme_slug')->orWhere('theme_slug', $themeSlug);
                });
            })
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        // 1. Exact target match
        if ($targetId !== null) {
            $exact = $candidates->first(fn (TemplateAssignment $a): bool => $a->scope === $scope && $a->target_id === $targetId);
            if ($exact !== null) {
                return $exact;
            }
        }

        // 2. Slug pattern match
        if ($slug !== null && $slug !== '') {
            $patternMatch = $candidates->first(fn (TemplateAssignment $a): bool => $a->scope === $scope
                && $a->target_id === null
                && ! empty($a->slug_pattern)
                && Str::is($a->slug_pattern, $slug));
            if ($patternMatch !== null) {
                return $patternMatch;
            }
        }

        // 3. Scope default
        if ($scope !== 'global') {
            $scopeDefault = $candidates->first(fn (TemplateAssignment $a): bool => $a->scope === $scope
                && $a->target_id === null
                && empty($a->slug_pattern));
            if ($scopeDefault !== null) {
                return $scopeDefault;
            }
        }

        // 4. Global default
        $resolved = $candidates->first(fn (TemplateAssignment $a): bool => $a->scope === 'global');

        $filtered = app(\App\Extensions\HookRegistry::class)->applyFilters(
            'cms.template.resolved',
            $resolved,
            $location,
            $scope,
            $targetId,
            $slug,
        );

        return $filtered instanceof TemplateAssignment ? $filtered : null;
    }
}
