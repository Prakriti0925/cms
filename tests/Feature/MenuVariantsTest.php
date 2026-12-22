<?php

namespace Tests\Feature;

use App\Content\Models\Menu;
use App\Content\Models\Page;
use App\Content\Models\Post;
use App\Content\Services\MenuNormalizer;
use App\Core\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuVariantsTest extends TestCase
{
    use RefreshDatabase;

    public function test_backward_compatibility_with_legacy_flat_json_items(): void
    {
        $menu = Menu::query()->create([
            'name' => 'Legacy Primary',
            'location' => 'primary',
            'items' => [
                ['label' => 'Docs', 'url' => '/docs'],
                ['label' => 'Blog', 'url' => '/blog'],
            ],
        ]);

        $normalized = app(MenuNormalizer::class)->normalizeMenu($menu, 'primary');

        $this->assertSame('inline', $normalized['variant']);
        $this->assertCount(2, $normalized['items']);
        $this->assertSame('/docs', $normalized['items'][0]['url']);
        $this->assertFalse($normalized['items'][0]['open_in_new_tab']);
        $this->assertSame([], $normalized['items'][0]['children']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Docs')
            ->assertSee('cms-nav--inline', false);
    }

    public function test_menu_normalizer_resolves_page_post_slugs_drops_unsafe_urls_and_caps_depth(): void
    {
        $publishedPage = Page::query()->create([
            'title' => 'Services',
            'slug' => 'services',
            'status' => Page::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);

        $draftPage = Page::query()->create([
            'title' => 'Hidden Draft',
            'slug' => 'hidden-draft',
            'status' => Page::STATUS_DRAFT,
        ]);

        $publishedPost = Post::query()->create([
            'title' => 'Release Notes',
            'slug' => 'release-notes',
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);

        $menu = Menu::query()->create([
            'name' => 'Rich Menu',
            'location' => 'primary',
            'variant' => 'dropdown',
            'items' => [
                [
                    'label' => 'Services',
                    'source' => 'page',
                    'target_id' => $publishedPage->id,
                    'open_in_new_tab' => true,
                    'children' => [
                        [
                            'label' => 'Release Notes',
                            'source' => 'post',
                            'target_id' => $publishedPost->id,
                            'children' => [
                                ['label' => 'Too Deep', 'source' => 'custom', 'url' => '/too-deep'],
                            ],
                        ],
                    ],
                ],
                ['label' => 'Draft Link', 'source' => 'page', 'target_id' => $draftPage->id],
                ['label' => 'XSS Attack', 'source' => 'custom', 'url' => 'javascript:alert(1)'],
                ['label' => 'Data Attack', 'source' => 'custom', 'url' => 'data:text/html,<script>'],
                ['label' => '', 'source' => 'custom', 'url' => '/missing-label'],
            ],
        ]);

        $normalized = app(MenuNormalizer::class)->normalizeMenu($menu, 'primary');

        $this->assertCount(1, $normalized['items']);
        $this->assertSame('/services', $normalized['items'][0]['url']);
        $this->assertTrue($normalized['items'][0]['open_in_new_tab']);
        $this->assertCount(1, $normalized['items'][0]['children']);
        $this->assertSame('/posts/release-notes', $normalized['items'][0]['children'][0]['url']);
        $this->assertSame([], $normalized['items'][0]['children'][0]['children']);
    }

    public function test_all_primary_and_footer_variants_render_cleanly_with_fallbacks(): void
    {
        foreach (array_keys(Menu::PRIMARY_VARIANTS) as $variant) {
            Menu::query()->delete();
            Menu::query()->create([
                'name' => "Primary {$variant}",
                'location' => 'primary',
                'variant' => $variant,
                'items' => [
                    [
                        'label' => 'Company',
                        'url' => '/about',
                        'open_in_new_tab' => true,
                        'children' => [
                            ['label' => 'Team', 'url' => '/team'],
                        ],
                    ],
                ],
            ]);

            $this->get('/')
                ->assertOk()
                ->assertSee('Company')
                ->assertSee('rel="noopener noreferrer"', false);
        }

        foreach (array_keys(Menu::FOOTER_VARIANTS) as $variant) {
            Menu::query()->where('location', 'footer')->delete();
            Menu::query()->create([
                'name' => "Footer {$variant}",
                'location' => 'footer',
                'variant' => $variant,
                'items' => [
                    [
                        'label' => 'Resources',
                        'url' => '/resources',
                        'children' => [
                            ['label' => 'Guides', 'url' => '/guides'],
                        ],
                    ],
                ],
            ]);

            $this->get('/')
                ->assertOk()
                ->assertSee('Resources');
        }

        // Unknown variant falls back safely to inline.
        Menu::query()->delete();
        Menu::query()->create([
            'name' => 'Unknown Variant',
            'location' => 'primary',
            'variant' => 'non_existent_variant',
            'items' => [['label' => 'Safe Link', 'url' => '/safe']],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Safe Link')
            ->assertSee('cms-nav--inline', false);
    }

    public function test_menu_policy_rbac_enforcement(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $editor = User::factory()->create(['role' => Role::Editor]);
        $author = User::factory()->create(['role' => Role::Author]);

        $menu = Menu::query()->create([
            'name' => 'RBAC Menu',
            'location' => 'primary',
            'items' => [['label' => 'Home', 'url' => '/']],
        ]);

        $this->assertTrue($admin->can('create', Menu::class));
        $this->assertTrue($admin->can('update', $menu));
        $this->assertTrue($admin->can('delete', $menu));

        $this->assertTrue($editor->can('create', Menu::class));
        $this->assertTrue($editor->can('update', $menu));
        $this->assertFalse($editor->can('delete', $menu));

        $this->assertFalse($author->can('viewAny', Menu::class));
        $this->assertFalse($author->can('create', Menu::class));
        $this->assertFalse($author->can('update', $menu));
        $this->assertFalse($author->can('delete', $menu));
    }
}
