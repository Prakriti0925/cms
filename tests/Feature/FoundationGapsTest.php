<?php

namespace Tests\Feature;

use App\Content\Models\Category;
use App\Content\Models\Page;
use App\Content\Models\Post;
use App\Content\Models\Tag;
use App\Models\User;
use App\PageBuilder\BlockStyleHelper;
use App\PageBuilder\DynamicFieldResolver;
use App\PageBuilder\Models\GlobalClass;
use App\PageBuilder\PageAssetCollector;
use App\PageBuilder\PageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FoundationGapsTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_asset_collector_validates_paths_and_deduplicates(): void
    {
        $collector = app(PageAssetCollector::class);
        $collector->reset();

        $collector->addAssets([
            'css' => ['/build/slider.css', '/build/slider.css', '../etc/passwd', 'https://evil.com/x.css', 'javascript:alert(1)'],
            'js' => ['/build/slider.js', '//evil.com/x.js', 'data:text/javascript,alert(1)'],
        ]);

        $manifest = $collector->manifest();
        $this->assertSame(['/build/slider.css'], $manifest['css']);
        $this->assertSame(['/build/slider.js'], $manifest['js']);
    }

    public function test_responsive_css_compiler_and_global_class_cache_invalidation(): void
    {
        $css = BlockStyleHelper::compileSelectorCss('.cms-cls-card', [
            'base' => [
                'padding' => '2rem',
                'background' => '#ffffff',
                'box_shadow' => 'md',
                'grid_columns' => 'repeat(3, minmax(0, 1fr))',
            ],
            'tablet' => ['padding' => '1.5rem', 'grid_columns' => 'repeat(2, minmax(0, 1fr))'],
            'mobile' => ['padding' => '1rem', 'grid_columns' => '1fr'],
            'hover' => ['background' => '#f8fafc', 'transform' => 'translateY(-2px)'],
        ]);

        $this->assertStringContainsString('.cms-cls-card { padding: 2rem;', $css);
        $this->assertStringContainsString('@media (max-width: 1024px)', $css);
        $this->assertStringContainsString('@media (max-width: 640px)', $css);
        $this->assertStringContainsString('.cms-cls-card:hover', $css);

        // Injection payloads are stripped
        $unsafe = BlockStyleHelper::compileDeclarations([
            'padding' => '1rem; background: url(javascript:alert(1))',
            'background' => 'expression(alert(1))',
            'color' => '#fff } body { display: none',
        ]);
        $this->assertSame('', $unsafe);

        // GlobalClass save bumps cache version key
        $before = Cache::get(GlobalClass::GLOBAL_CLASSES_VERSION_CACHE_KEY);
        $gc = GlobalClass::query()->create([
            'name' => 'Elevated Card',
            'slug' => 'elevated-card',
            'styles' => ['base' => ['padding' => '2rem']],
        ]);
        $after = Cache::get(GlobalClass::GLOBAL_CLASSES_VERSION_CACHE_KEY);
        $this->assertNotNull($after);
        $this->assertNotSame($before, $after);

        // Layered CSS puts cms-global before cms-blocks
        $layered = BlockStyleHelper::compilePageCss([
            ['id' => 'b1', 'type' => 'text', 'data' => ['style' => ['base' => ['padding' => '1rem']]]],
        ], [$gc]);
        $this->assertStringContainsString('@layer cms-global, cms-blocks;', $layered);
        $this->assertStringContainsString('.cms-cls-elevated-card', $layered);
        $this->assertStringContainsString('.cms-blk-b1', $layered);
    }

    public function test_dynamic_field_resolver_item_and_safe_field_security(): void
    {
        $author = User::factory()->create(['name' => 'Jane Doe']);
        $post = Post::query()->create([
            'title' => 'Hello {{ site.name }}',
            'slug' => 'hello-post',
            'excerpt' => 'Short summary',
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
            'author_id' => $author->id,
        ]);

        $resolver = app(DynamicFieldResolver::class);

        // Resolves item.* without recursively re-evaluating {{ site.name }} inside post title
        $resolvedTitle = $resolver->resolveString('{{ item.title | "Fallback" }}', ['item' => $post]);
        $this->assertSame('Hello {{ site.name }}', $resolvedTitle);

        $resolvedUrl = $resolver->resolveString('{{ item.url }}', ['item' => $post], true);
        $this->assertSame('/blog/hello-post', $resolvedUrl);

        // Safe scalar field.* resolves, denied keys blocked
        $safeVal = $resolver->resolveString('{{ field.subtitle | "None" }}', [
            'fields' => ['subtitle' => 'Agency Ready', 'password' => 'secret123', 'remember_token' => 'tok'],
        ]);
        $this->assertSame('Agency Ready', $safeVal);

        $blockedVal = $resolver->resolveString('{{ field.password | "Blocked" }}', [
            'fields' => ['password' => 'secret123'],
        ]);
        $this->assertSame('Blocked', $blockedVal);
    }

    public function test_frontend_content_routes_and_loop_grid_eager_loading(): void
    {
        $author = User::factory()->create(['name' => 'Writer']);
        $cat = Category::query()->create(['name' => 'News', 'slug' => 'news']);
        $tag = Tag::query()->create(['name' => 'Laravel', 'slug' => 'laravel']);

        $published = Post::query()->create([
            'title' => 'Published Article',
            'slug' => 'published-article',
            'excerpt' => 'Great excerpt',
            'body' => '<p>Body text</p>',
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now()->subHour(),
            'author_id' => $author->id,
            'category_id' => $cat->id,
        ]);
        $published->tags()->attach($tag->id);

        Post::query()->create([
            'title' => 'Draft Article',
            'slug' => 'draft-article',
            'status' => Post::STATUS_DRAFT,
            'author_id' => $author->id,
        ]);

        // Blog archive, single post, category, tag, and search routes work
        $this->get('/blog')->assertOk()->assertSee('Published Article')->assertDontSee('Draft Article');
        $this->get('/blog/published-article')->assertOk()->assertSee('Published Article');
        $this->get('/blog/draft-article')->assertNotFound();
        $this->get('/category/news')->assertOk()->assertSee('Published Article');
        $this->get('/tag/laravel')->assertOk()->assertSee('Published Article');
        $this->get('/search?q=Published')->assertOk()->assertSee('Published Article');

        // LoopGrid renders published posts only with bounded queries and respects recursion depth guard
        DB::enableQueryLog();
        $html = app(PageRenderer::class)->render([
            'schema_version' => 1,
            'blocks' => [
                ['type' => 'loop_grid', 'data' => ['source' => 'posts', 'limit' => 50, 'columns' => 3]],
            ],
        ]);
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertStringContainsString('Published Article', $html);
        $this->assertStringNotContainsString('Draft Article', $html);
        $this->assertLessThan(12, $queries);

        // Recursion depth guard skips nested loop_grid
        $nestedHtml = app(PageRenderer::class)->render([
            'schema_version' => 1,
            'blocks' => [
                ['type' => 'loop_grid', 'data' => ['source' => 'posts']],
            ],
        ], ['loop_depth' => 1]);
        $this->assertStringContainsString('Nested Loop Grid skipped', $nestedHtml);
    }
}
