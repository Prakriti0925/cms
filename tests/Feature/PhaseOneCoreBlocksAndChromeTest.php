<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Content\Models\Category;
use App\Content\Models\Page;
use App\Content\Models\Post;
use App\Models\User;
use App\PageBuilder\PageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseOneCoreBlocksAndChromeTest extends TestCase
{
    use RefreshDatabase;

    public function test_per_page_chrome_toggles_hide_header_and_footer_on_landing_pages(): void
    {
        $landing = Page::query()->create([
            'title' => 'Distraction Free Landing',
            'slug' => 'landing-clean',
            'status' => Page::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
            'schema_version' => 1,
            'hide_header' => true,
            'hide_footer' => true,
            'hide_announcement_bar' => true,
            'document' => [
                'schema_version' => 1,
                'blocks' => [['type' => 'heading', 'data' => ['heading' => 'Clean Offer', 'level' => 'h1']]],
            ],
        ]);

        $this->get('/landing-clean')
            ->assertOk()
            ->assertSee('Clean Offer')
            ->assertDontSee('<header class="cms-header"', false)
            ->assertDontSee('<footer class="cms-footer"', false);
    }

    public function test_badge_text_link_callout_and_breadcrumbs_render_safely_with_json_ld(): void
    {
        $author = User::factory()->create();
        $cat = Category::query()->create(['name' => 'Guides', 'slug' => 'guides']);
        $post = Post::query()->create([
            'title' => 'Atomic CSS Guide',
            'slug' => 'atomic-css-guide',
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
            'author_id' => $author->id,
            'category_id' => $cat->id,
        ]);

        $html = app(PageRenderer::class)->render([
            'schema_version' => 1,
            'blocks' => [
                [
                    'type' => 'badge',
                    'data' => [
                        'tag' => 'span',
                        'text' => 'v4 Atomic',
                        'variant' => 'primary',
                        'icon_svg' => '<svg onload="alert(1)"><script>alert(1)</script><circle cx="6" cy="6" r="5"/></svg>',
                    ],
                ],
                [
                    'type' => 'text_link',
                    'data' => [
                        'label' => 'Read Docs',
                        'url' => 'https://example.com/docs',
                        'open_in_new_tab' => true,
                        'nofollow' => true,
                        'sponsored' => true,
                    ],
                ],
                [
                    'type' => 'callout',
                    'data' => [
                        'variant' => 'warning',
                        'title' => 'Note',
                        'body' => '<script>alert(1)</script><p>Safe callout</p>',
                        'dismissible' => true,
                    ],
                ],
                [
                    'type' => 'breadcrumbs',
                    'data' => ['separator' => '›', 'show_home' => true, 'home_label' => 'Home'],
                ],
            ],
        ], ['post' => $post]);

        $this->assertStringContainsString('v4 Atomic', $html);
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringNotContainsString('onload=', $html);
        $this->assertStringContainsString('rel="noopener noreferrer nofollow sponsored"', $html);
        $this->assertStringContainsString('Safe callout', $html);
        $this->assertStringContainsString('cms-callout--warning', $html);
        $this->assertStringContainsString('BreadcrumbList', $html);
        $this->assertStringContainsString('Guides', $html);
        $this->assertStringContainsString('Atomic CSS Guide', $html);
    }
}
