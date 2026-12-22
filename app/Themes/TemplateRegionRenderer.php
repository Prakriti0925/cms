<?php

namespace App\Themes;

use App\Content\Models\Page;
use App\Content\Models\Post;
use App\PageBuilder\PageRenderer;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Renders TemplateAssignment documents for layout chrome regions
 * (announcement bar, header, footer) via the TemplateResolver + PageRenderer pipeline.
 */
class TemplateRegionRenderer
{
    public const REGIONS = ['announcement_bar', 'header', 'footer'];

    public function __construct(
        private readonly TemplateResolver $resolver,
        private readonly PageRenderer $renderer,
    ) {}

    /**
     * Resolve and render every chrome region for the current request context.
     * A null value means "no active assignment — fall back to default theme chrome".
     *
     * @return array<string, string|null>
     */
    public function renderRegions(?Page $page = null, ?Post $post = null): array
    {
        $regions = array_fill_keys(self::REGIONS, null);

        if (! Schema::hasTable('template_assignments')) {
            return $regions;
        }

        [$scope, $targetId, $slug] = $this->resolveScope($page, $post);
        $context = array_filter(['page' => $page, 'post' => $post]);

        foreach (self::REGIONS as $location) {
            $regions[$location] = $this->renderRegion($location, $scope, $targetId, $slug, $context);
        }

        return $regions;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function renderRegion(string $location, string $scope, ?int $targetId, ?string $slug, array $context = []): ?string
    {
        try {
            $assignment = $this->resolver->resolve($location, $scope, $targetId, $slug);

            if ($assignment === null || ! is_array($assignment->document)) {
                return null;
            }

            $blocks = $assignment->document['blocks'] ?? null;
            if (! is_array($blocks) || $blocks === []) {
                return null;
            }

            $html = trim($this->renderer->render($assignment->document, $context));

            return $html !== '' ? $html : null;
        } catch (Throwable $e) {
            // Never let a broken template assignment take down public pages.
            report($e);

            return null;
        }
    }

    /**
     * @return array{0: string, 1: ?int, 2: ?string}
     */
    private function resolveScope(?Page $page, ?Post $post): array
    {
        if ($post instanceof Post && $post->exists) {
            return ['post', (int) $post->getKey(), $post->slug];
        }

        if ($page instanceof Page && $page->exists) {
            return ['page', (int) $page->getKey(), $page->slug];
        }

        return ['global', null, null];
    }
}
