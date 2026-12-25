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
        $document = $page->draftDocument();
        $metadata = $page->draftMetadata();
        $title = $page->draftTitle();
        $revisionLabel = 'Current Draft';

        if ($revisionId !== null && $revisionId !== '') {
            $revision = $page->revisions()->whereKey((int) $revisionId)->first();
            if ($revision === null) {
                abort(404);
            }

            $document = is_array($revision->document)
                ? $revision->document
                : $document;
            $metadata = is_array($revision->metadata)
                ? $revision->metadata
                : $metadata;
            $title = (string) ($revision->title ?? $title);
            $revisionLabel = 'Revision v'.$revision->version;
        }

        // Render metadata and chrome flags from the draft/revision without
        // touching the persisted page row. The public route keeps using the
        // live document.
        $previewPage = clone $page;
        $previewPage->forceFill([
            'title' => $title,
            'slug' => (string) ($metadata['slug'] ?? $page->slug),
            'meta_title' => $metadata['meta_title'] ?? null,
            'meta_description' => $metadata['meta_description'] ?? null,
            'hide_header' => (bool) ($metadata['hide_header'] ?? false),
            'hide_footer' => (bool) ($metadata['hide_footer'] ?? false),
            'hide_announcement_bar' => (bool) ($metadata['hide_announcement_bar'] ?? false),
        ]);

        $renderedBlocks = $this->renderer->render($document, ['page' => $previewPage]);

        $banner = '<div role="status" style="background:#1e293b;color:#f8fafc;padding:0.5rem 1rem;font-size:0.8125rem;display:flex;justify-content:space-between;align-items:center;">'
            .'<span><strong>Draft Preview — Not Live</strong> ('.e($revisionLabel).')</span>'
            .'<button type="button" onclick="this.parentElement.remove()" style="background:transparent;border:1px solid #475569;color:#f8fafc;padding:0.125rem 0.5rem;border-radius:0.25rem;cursor:pointer;">Dismiss</button>'
            .'</div>';

        $html = view('theme::page', [
            'page' => $previewPage,
            'renderedBlocks' => $banner.$renderedBlocks,
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }
}
