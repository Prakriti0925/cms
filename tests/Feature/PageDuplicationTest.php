<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Content\Models\Page;
use App\Content\Services\PageDuplicator;
use App\Core\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageDuplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicates_page_with_unique_slug_independent_blocks_seo_and_draft_default(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);

        $source = Page::query()->create([
            'title' => 'Landing Page',
            'slug' => 'landing-page',
            'status' => 'published',
            'published_at' => now()->subDay(),
            'meta_title' => 'Landing SEO Title',
            'meta_description' => 'Landing SEO Description',
            'hide_header' => true,
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    ['id' => 'b-1', 'type' => 'heading', 'data' => ['heading' => 'Original Title']],
                ],
            ],
            'draft' => [
                'schema_version' => 1,
                'blocks' => [
                    ['id' => 'b-1', 'type' => 'heading', 'data' => ['heading' => 'Original Draft']],
                ],
            ],
        ]);

        $duplicator = app(PageDuplicator::class);
        $copy1 = $duplicator->duplicate($source, actor: $admin);
        $copy2 = $duplicator->duplicate($source, title: 'Landing Page (Copy)', slug: $copy1->slug, actor: $admin);

        $this->assertNotSame($source->id, $copy1->id);
        $this->assertSame('Landing Page (Copy)', $copy1->title);
        $this->assertSame('landing-page-copy', $copy1->slug);
        $this->assertSame('landing-page-copy-2', $copy2->slug);
        $this->assertSame('draft', $copy1->status);
        $this->assertNull($copy1->published_at);
        $this->assertSame('Landing SEO Title', $copy1->meta_title);
        $this->assertSame('Landing SEO Description', $copy1->meta_description);
        $this->assertTrue((bool) $copy1->hide_header);

        // Mutating duplicate blocks does not affect source
        $copy1->draft = [
            'schema_version' => 1,
            'blocks' => [
                ['id' => 'b-1', 'type' => 'heading', 'data' => ['heading' => 'Mutated Copy']],
            ],
        ];
        $copy1->save();

        $source->refresh();
        $this->assertSame('Original Draft', $source->draft['blocks'][0]['data']['heading']);
        $this->assertSame('published', $source->status);
    }
}
