<?php

namespace App\Http\Controllers;

use App\Content\Models\Page;
use App\Content\Models\Post;
use App\PageBuilder\PageRenderer;
use App\Themes\TemplateResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(
        private readonly TemplateResolver $templates,
        private readonly PageRenderer $renderer,
    ) {}

    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $query = mb_substr($query, 0, 100);
        $escaped = addcslashes($query, '%_\\');

        $pages = $query !== ''
            ? Page::query()
                ->published()
                ->where(function ($q) use ($escaped): void {
                    $q->where('title', 'like', "%{$escaped}%")
                        ->orWhere('meta_description', 'like', "%{$escaped}%");
                })
                ->limit(10)
                ->get()
            : collect();

        $posts = $query !== ''
            ? Post::query()
                ->published()
                ->with(['author', 'category'])
                ->where(function ($q) use ($escaped): void {
                    $q->where('title', 'like', "%{$escaped}%")
                        ->orWhere('excerpt', 'like', "%{$escaped}%");
                })
                ->latest('published_at')
                ->paginate(10)
                ->withQueryString()
            : Post::query()->whereRaw('1 = 0')->paginate(10);

        $assignment = $this->templates->resolve('search', 'global');
        $renderedTemplate = $assignment && is_array($assignment->document)
            ? $this->renderer->render($assignment->document, [])
            : null;

        return view('theme::search', [
            'query' => $query,
            'pages' => $pages,
            'posts' => $posts,
            'renderedTemplate' => $renderedTemplate,
        ]);
    }
}
