<?php

namespace Tests\Feature;

use App\Content\Models\Page;
use App\Content\Models\Post;
use App\PageBuilder\HtmlSanitizer;
use App\PageBuilder\PageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class RichEditorAndSitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_html_sanitizer_strips_xss_and_unsafe_schemes_while_preserving_safe_html(): void
    {
        $sanitizer = app(HtmlSanitizer::class);

        $dirty = '<p>Hello <strong>World</strong> <em>CMS</em></p>'
            .'<script>alert(1)</script>'
            .'<div style="position:fixed" onclick="evil()">Div</div>'
            .'<a href="javascript:alert(1)">JS</a>'
            .'<a href="data:text/html,xss">Data</a>'
            .'<a href="file:///etc/passwd">File</a>'
            .'<a href="https://example.com/docs">Safe</a>';

        $clean = $sanitizer->sanitize($dirty);

        $this->assertStringContainsString('<p>Hello <strong>World</strong> <em>CMS</em></p>', $clean);
        $this->assertStringContainsString('<a href="https://example.com/docs">Safe</a>', $clean);
        $this->assertStringNotContainsString('<script>', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('position:fixed', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('data:text', $clean);
        $this->assertStringNotContainsString('file://', $clean);
    }

    public function test_html_sanitizer_and_page_renderer_handle_tiptap_json_payloads_safely(): void
    {
        $tiptapDoc = [
            'type' => 'doc',
            'content' => [
                [
                    'type' => 'paragraph',
                    'content' => [
                        ['type' => 'text', 'text' => 'Safe ', 'marks' => [['type' => 'bold']]],
                        [
                            'type' => 'text',
                            'text' => 'Bad Link',
                            'marks' => [['type' => 'link', 'attrs' => ['href' => "\x00javascript:alert(1)"]]],
                        ],
                        [
                            'type' => 'text',
                            'text' => ' Good Link',
                            'marks' => [['type' => 'link', 'attrs' => ['href' => 'https://example.com']]],
                        ],
                    ],
                ],
                [
                    'type' => 'rawHtml', // Disallowed node type -> stripped
                    'content' => [['type' => 'text', 'text' => '<script>evil()</script>']],
                ],
            ],
        ];

        $html = app(PageRenderer::class)->render([
            'schema_version' => 1,
            'blocks' => [
                [
                    'type' => 'text',
                    'schema_version' => 1,
                    'data' => [
                        'heading' => 'JSON Rich Text',
                        'body' => $tiptapDoc,
                    ],
                ],
            ],
        ]);

        $this->assertStringContainsString('<strong>Safe </strong>', $html);
        $this->assertStringContainsString('<a href="https://example.com"> Good Link</a>', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_sitemap_command_includes_only_published_pages_and_posts_with_no_marketplace_refs(): void
    {
        Page::query()->create([
            'title' => 'Home',
            'slug' => 'home',
            'status' => Page::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
        Page::query()->create([
            'title' => 'About',
            'slug' => 'about',
            'status' => Page::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
        Page::query()->create([
            'title' => 'Secret Draft',
            'slug' => 'secret-draft',
            'status' => Page::STATUS_DRAFT,
        ]);
        Page::query()->create([
            'title' => 'Future Page',
            'slug' => 'future-page',
            'status' => Page::STATUS_SCHEDULED,
            'published_at' => now()->addDays(5),
        ]);
        Post::query()->create([
            'title' => 'Hello World',
            'slug' => 'hello-world',
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now()->subHour(),
        ]);

        $tmpSitemap = storage_path('framework/testing/sitemap-'.uniqid().'.xml');

        try {
            $this->artisan('cms:sitemap-generate', ['--output' => $tmpSitemap])
                ->assertSuccessful();

            $xml = File::get($tmpSitemap);

            $this->assertStringContainsString('/about</loc>', $xml);
            $this->assertStringContainsString('/posts/hello-world</loc>', $xml);
            $this->assertStringNotContainsString('secret-draft', $xml);
            $this->assertStringNotContainsString('future-page', $xml);
            $this->assertStringNotContainsString('/preview/', $xml);
            $this->assertStringNotContainsString('marketplace', $xml);
        } finally {
            if (File::exists($tmpSitemap)) {
                File::delete($tmpSitemap);
            }
        }
    }
}
