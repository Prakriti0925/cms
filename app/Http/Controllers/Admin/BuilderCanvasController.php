<?php

namespace App\Http\Controllers\Admin;

use App\Content\Models\Page;
use App\Http\Controllers\Controller;
use App\PageBuilder\DocumentSchema;
use App\PageBuilder\PageRenderer;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BuilderCanvasController extends Controller
{
    public function show(Page $page, PageRenderer $renderer): Response
    {
        Gate::authorize('update', $page);

        $document = is_array($page->document)
            ? $page->document
            : ['schema_version' => $page->schema_version ?? DocumentSchema::CURRENT_VERSION, 'blocks' => []];

        $renderedBlocks = $renderer->render($document, [
            'page' => $page,
            'editor_mode' => true,
        ]);

        return response()
            ->view('filament.pages.builder-canvas', [
                'page' => $page,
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
