<?php

namespace Tests\Feature;

use App\Content\Models\Page;
use App\Core\Enums\Role;
use App\Filament\Pages\VisualPageBuilder;
use App\Models\User;
use App\PageBuilder\PageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GutenbergBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_new_gutenberg_blocks_render_cleanly_including_nested_columns(): void
    {
        $html = app(PageRenderer::class)->render([
            'schema_version' => 1,
            'blocks' => [
                ['type' => 'heading', 'schema_version' => 1, 'data' => ['level' => 'h2', 'heading' => 'Section Title']],
                [
                    'type' => 'columns',
                    'schema_version' => 1,
                    'data' => [
                        'layout' => '66_33',
                        'columns' => [
                            ['blocks' => [['type' => 'list', 'schema_version' => 1, 'data' => ['ordered' => true, 'items' => ['Alpha', 'Beta']]]]],
                            ['blocks' => [['type' => 'quote', 'schema_version' => 1, 'data' => ['quote' => 'Ship clean code.', 'citation' => 'Team']]]],
                        ],
                    ],
                ],
                ['type' => 'buttons', 'schema_version' => 1, 'data' => ['buttons' => [['label' => 'Safe', 'url' => '/go', 'variant' => 'primary'], ['label' => 'Bad', 'url' => 'javascript:alert(1)', 'variant' => 'outline']]]],
                ['type' => 'spacer', 'schema_version' => 1, 'data' => ['height' => '4rem']],
                ['type' => 'divider', 'schema_version' => 1, 'data' => ['style' => 'dashed']],
                ['type' => 'code', 'schema_version' => 1, 'data' => ['language' => 'php', 'code' => 'echo 1;']],
                ['type' => 'details', 'schema_version' => 1, 'data' => ['summary' => 'More Info', 'body' => '<p>Inside details</p>']],
                ['type' => 'math', 'schema_version' => 1, 'data' => ['formula' => 'a^2 + b^2 = c^2']],
                ['type' => 'preformatted', 'schema_version' => 1, 'data' => ['text' => 'Pre text']],
                ['type' => 'table', 'schema_version' => 1, 'data' => ['headers' => ['Col A'], 'rows' => [['Val 1']]]],
                ['type' => 'audio', 'schema_version' => 1, 'data' => ['media_url' => '/storage/a.mp3']],
                ['type' => 'video', 'schema_version' => 1, 'data' => ['media_url' => '/storage/v.mp4']],
                ['type' => 'document', 'schema_version' => 1, 'data' => ['media_url' => '/storage/f.pdf', 'label' => 'Spec PDF']],
                ['type' => 'site_title', 'schema_version' => 1, 'data' => ['heading' => '{{ site.name }}']],
                ['type' => 'post_list', 'schema_version' => 1, 'data' => ['heading' => 'News', 'limit' => 2]],
                ['type' => 'embed', 'schema_version' => 1, 'data' => ['embed_url' => 'https://www.youtube.com/embed/abc']],
            ],
        ]);

        $this->assertStringContainsString('<h2', $html);
        $this->assertStringContainsString('Section Title', $html);
        $this->assertStringContainsString('grid-template-columns: 2fr 1fr', $html);
        $this->assertStringContainsString('<li>Alpha</li>', $html);
        $this->assertStringContainsString('Ship clean code.', $html);
        $this->assertStringContainsString('href="/go"', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringContainsString('height: 4rem', $html);
        $this->assertStringContainsString('border-top: 1px dashed', $html);
        $this->assertStringContainsString('echo 1;', $html);
        $this->assertStringContainsString('More Info', $html);
        $this->assertStringContainsString('a^2 + b^2 = c^2', $html);
        $this->assertStringContainsString('Pre text', $html);
        $this->assertStringContainsString('Val 1', $html);
        $this->assertStringContainsString('<audio controls', $html);
        $this->assertStringContainsString('<video controls', $html);
        $this->assertStringContainsString('Spec PDF', $html);
        $this->assertStringContainsString('https://www.youtube.com/embed/abc', $html);
    }

    public function test_page_inspector_updates_patterns_and_revision_restore(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $page = Page::query()->create([
            'title' => 'Original Title',
            'slug' => 'original-title',
            'status' => Page::STATUS_DRAFT,
            'author_id' => $admin->id,
            'document' => ['schema_version' => 1, 'blocks' => [['type' => 'heading', 'schema_version' => 1, 'data' => ['level' => 'h2', 'heading' => 'V1 Heading']]]],
        ]);
        $v1 = $page->createRevision($admin, 'v1');

        Livewire::actingAs($admin)
            ->test(VisualPageBuilder::class, ['record' => $page])
            ->set('pageTitle', 'Updated Title')
            ->set('pageSlug', 'updated-slug')
            ->set('metaTitle', 'SEO Title')
            ->set('metaDescription', 'SEO Description')
            ->call('insertPattern', 'landing_hero_cta')
            ->assertCount('blocks', 3)
            ->call('publish')
            ->call('restoreRevision', $v1->id)
            ->assertCount('blocks', 1)
            ->assertSet('pageTitle', 'Original Title');

        $fresh = $page->fresh();
        $this->assertSame('Updated Title', $fresh->title);
        $this->assertSame('updated-slug', $fresh->slug);
        $this->assertSame('SEO Title', $fresh->meta_title);
        $this->assertSame('SEO Description', $fresh->meta_description);
        $this->assertSame(Page::STATUS_PUBLISHED, $fresh->status);
    }
}
