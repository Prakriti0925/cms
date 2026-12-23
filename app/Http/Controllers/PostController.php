<?php

namespace App\Http\Controllers;

use App\Content\Models\Category;
use App\Content\Models\Post;
use App\Content\Models\Tag;
use App\PageBuilder\PageRenderer;
use App\Themes\TemplateResolver;
use Illuminate\Contracts\View\View;

class PostController extends Controller
{
    public function __construct(
        private readonly TemplateResolver $templates,
        private readonly PageRenderer $renderer,
    ) {}

    public function index(): View
    {
        $posts = Post::query()
            ->published()
            ->with(['author', 'featuredMedia', 'category'])
            ->latest('published_at')
            ->paginate(12);

        $assignment = $this->templates->resolve('archive', 'archive');
        $renderedTemplate = $assignment && is_array($assignment->document)
            ? $this->renderer->render($assignment->document, [])
            : null;

        return view('theme::posts.index', [
            'title' => 'Blog',
            'posts' => $posts,
            'renderedTemplate' => $renderedTemplate,
        ]);
    }

    public function show(string $slug): View
    {
        $post = Post::query()
            ->published()
            ->with(['author', 'featuredMedia', 'category', 'tags'])
            ->where('slug', $slug)
            ->firstOrFail();

        $assignment = $this->templates->resolve('single_post', 'post', $post->getKey(), $post->slug);
        $renderedTemplate = $assignment && is_array($assignment->document)
            ? $this->renderer->render($assignment->document, ['post' => $post, 'author' => $post->author])
            : null;

        return view('theme::posts.show', [
            'post' => $post,
            'renderedTemplate' => $renderedTemplate,
        ]);
    }

    public function category(string $slug): View
    {
        $category = Category::query()->where('slug', $slug)->firstOrFail();
        $posts = Post::query()
            ->published()
            ->where('category_id', $category->getKey())
            ->with(['author', 'featuredMedia', 'category'])
            ->latest('published_at')
            ->paginate(12);

        $assignment = $this->templates->resolve('archive', 'taxonomy', $category->getKey(), $category->slug);
        $renderedTemplate = $assignment && is_array($assignment->document)
            ? $this->renderer->render($assignment->document, [])
            : null;

        return view('theme::posts.index', [
            'title' => 'Category: '.$category->name,
            'posts' => $posts,
            'renderedTemplate' => $renderedTemplate,
        ]);
    }

    public function tag(string $slug): View
    {
        $tag = Tag::query()->where('slug', $slug)->firstOrFail();
        $posts = $tag->posts()
            ->published()
            ->with(['author', 'featuredMedia', 'category'])
            ->latest('published_at')
            ->paginate(12);

        $assignment = $this->templates->resolve('archive', 'taxonomy', $tag->getKey(), $tag->slug);
        $renderedTemplate = $assignment && is_array($assignment->document)
            ? $this->renderer->render($assignment->document, [])
            : null;

        return view('theme::posts.index', [
            'title' => 'Tag: '.$tag->name,
            'posts' => $posts,
            'renderedTemplate' => $renderedTemplate,
        ]);
    }
}
