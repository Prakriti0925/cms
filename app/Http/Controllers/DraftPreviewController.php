<?php

namespace App\Http\Controllers;

use App\Content\Models\Page;
use App\PageBuilder\DocumentSchema;
use App\PageBuilder\PageRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DraftPreviewController extends Controller
{
    public function __construct(
        private readonly PageRenderer $renderer,
    ) {}

    public function show(Request $request, Page $page): Response
    {
        $revisionId = $request->query('revision');
        $document = $page->document ?? [
            'schema_version' => $page->schema_version ?? DocumentSchema::CURRENT_VERSION,
            'blocks' => [],
        ];
        $revisionLabel = 'Current Draft';

        if ($revisionId !== null && $revisionId !== '') {
            $revision = $page->revisions()->whereKey((int) $revisionId)->first();
            if ($revision === null) {
                abort(404);
            }

            $document = is_array($revision->document) ? $revision->document : $document;
            $revisionLabel = 'Revision v'.$revision->version;
        }

        $renderedBlocks = $this->renderer->render($document, ['page' => $page]);

        $banner = '<div role="status" style="background:#1e293b;color:#f8fafc;padding:0.5rem 1rem;font-size:0.8125rem;display:flex;justify-content:space-between;align-items:center;">'
            .'<span><strong>Draft Preview — Not Live</strong> ('.e($revisionLabel).')</span>'
            .'<button type="button" onclick="this.parentElement.remove()" style="background:transparent;border:1px solid #475569;color:#f8fafc;padding:0.125rem 0.5rem;border-radius:0.25rem;cursor:pointer;">Dismiss</button>'
            .'</div>';

        $html = view('theme::page', [
            'page' => $page,
            'renderedBlocks' => $banner.$renderedBlocks,
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }
}
