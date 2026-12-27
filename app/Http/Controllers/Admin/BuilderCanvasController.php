<?php

namespace App\Http\Controllers\Admin;

use App\Content\Models\Page;
use App\Http\Controllers\Controller;
use App\PageBuilder\BlockIdNormalizer;
use App\PageBuilder\PageRenderer;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BuilderCanvasController extends Controller
{
    public function show(Page $page, PageRenderer $renderer): Response
    {
        Gate::authorize('update', $page);

        $document = BlockIdNormalizer::normalize($page->draftDocument(), $page->getKey());
        $metadata = $page->draftMetadata();

        $canvasPage = clone $page;
        $canvasPage->forceFill([
            'title' => $page->draftTitle(),
            'slug' => (string) ($metadata['slug'] ?? $page->slug),
            'meta_title' => $metadata['meta_title'] ?? null,
            'meta_description' => $metadata['meta_description'] ?? null,
            'hide_header' => (bool) ($metadata['hide_header'] ?? false),
            'hide_footer' => (bool) ($metadata['hide_footer'] ?? false),
            'hide_announcement_bar' => (bool) ($metadata['hide_announcement_bar'] ?? false),
        ]);

        $renderedBlocks = $renderer->render($document, [
            'page' => $canvasPage,
            'editor_mode' => true,
        ]);

        return response()
            ->view('filament.pages.builder-canvas', [
                'page' => $canvasPage,
                'renderedBlocks' => $renderedBlocks,
                'builderCanvasMode' => true,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('X-Frame-Options', 'SAMEORIGIN')
            ->header('Content-Security-Policy', "frame-ancestors 'self'");
    }

    public function blank(): Response
    {
        Gate::authorize('create', Page::class);

        $page = new Page([
            'title' => 'Untitled Page',
            'slug' => 'untitled',
            'status' => Page::STATUS_DRAFT,
        ]);

        return response()
            ->view('filament.pages.builder-canvas', [
                'page' => $page,
                'renderedBlocks' => '',
                'builderCanvasMode' => true,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('X-Frame-Options', 'SAMEORIGIN')
            ->header('Content-Security-Policy', "frame-ancestors 'self'");
    }
}
