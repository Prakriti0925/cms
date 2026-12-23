<?php

namespace App\Http\Controllers;

use App\Content\Models\Page;
use App\PageBuilder\DocumentSchema;
use App\PageBuilder\Models\BlockPreset;
use App\PageBuilder\Models\GlobalClass;
use App\PageBuilder\PageAssetCollector;
use App\PageBuilder\PageRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class PageController extends Controller
{
    public function __construct(
        private readonly PageRenderer $renderer,
    ) {}

    public function home(): View
    {
        if (! Schema::hasTable('pages')) {
            return view('theme::home');
        }

        $page = Page::query()
            ->published()
            ->where('slug', 'home')
            ->first();

        if ($page === null) {
            return view('theme::home');
        }

        return $this->renderPage($page);
    }

    public function show(string $slug): View
    {
        $page = Page::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        return $this->renderPage($page);
    }

    private function renderPage(Page $page): View
    {
        $document = $page->document ?? [
            'schema_version' => $page->schema_version ?? DocumentSchema::CURRENT_VERSION,
            'blocks' => [],
        ];

        $presetsVersion = (string) Cache::get(BlockPreset::PRESETS_VERSION_CACHE_KEY, '1');
        $globalClassesVersion = (string) Cache::get(GlobalClass::GLOBAL_CLASSES_VERSION_CACHE_KEY, '1');
        $cacheKey = sprintf(
            'cms:page:%d:%d:presets:%s:gcls:%s',
            $page->getKey(),
            $page->updated_at?->getTimestamp() ?? 0,
            $presetsVersion,
            $globalClassesVersion,
        );

        $collector = app(PageAssetCollector::class);
        $cached = Cache::remember(
            $cacheKey,
            now()->addMinutes(30),
            function () use ($document, $page, $collector): array {
                $collector->reset();
                $html = $this->renderer->render($document, ['page' => $page]);

                return [
                    'html' => $html,
                    'assets' => $collector->manifest(),
                    'css' => $collector->compiledCss(),
                ];
            },
        );

        $collector->merge($cached['assets'] ?? [], (string) ($cached['css'] ?? ''));

        return view('theme::page', [
            'page' => $page,
            'renderedBlocks' => (string) ($cached['html'] ?? ''),
        ]);
    }
}
