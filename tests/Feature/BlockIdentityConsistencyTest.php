<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Content\Models\Page;
use App\Core\Enums\Role;
use App\Models\User;
use App\PageBuilder\BlockIdNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlockIdentityConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_and_canvas_return_identical_block_ids_for_legacy_blocks_without_ids(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);

        $page = Page::query()->create([
            'title' => 'Legacy Page',
            'slug' => 'legacy-page',
            'status' => Page::STATUS_DRAFT,
            'document' => [
                'schema_version' => 1,
                'blocks' => [
                    [
                        'type' => 'heading',
                        'schema_version' => 1,
                        'data' => ['heading' => 'Hello', 'level' => 'h2'],
                    ],
                    [
                        'id' => 'existing-stable-id',
                        'type' => 'heading',
                        'schema_version' => 1,
                        'data' => ['heading' => 'Keep Me', 'level' => 'h3'],
                    ],
                ],
            ],
        ]);

        $apiResponse = $this->actingAs($admin)
            ->getJson(route('builder.api.show', $page))
            ->assertOk();

        $vueBlocks = $apiResponse->json('document.blocks');
        $this->assertCount(2, $vueBlocks);

        $generatedId = $vueBlocks[0]['id'];
        $this->assertNotEmpty($generatedId);
        $this->assertSame('existing-stable-id', $vueBlocks[1]['id']);

        // Reloading show() must return the exact same ID (never a new random UUID).
        $apiReload = $this->actingAs($admin)
            ->getJson(route('builder.api.show', $page))
            ->assertOk();
        $this->assertSame($generatedId, $apiReload->json('document.blocks.0.id'));

        // Canvas HTML must contain the exact same data-cms-block-id and cms-blk-{id} class.
        $canvasHtml = $this->actingAs($admin)
            ->get(route('builder.canvas', $page))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-cms-block-id="'.$generatedId.'"', (string) $canvasHtml);
        $this->assertStringContainsString('cms-blk-'.$generatedId, (string) $canvasHtml);
        $this->assertStringContainsString('data-cms-block-id="existing-stable-id"', (string) $canvasHtml);
    }

    public function test_normalizer_assigns_stable_ids_to_nested_blocks_and_preserves_existing(): void
    {
        $doc = [
            'schema_version' => 1,
            'blocks' => [
                [
                    'type' => 'columns',
                    'data' => [
                        'columns' => [
                            [
                                'blocks' => [
                                    ['type' => 'heading', 'data' => ['heading' => 'Nested']],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $first = BlockIdNormalizer::normalize($doc, 42);
        $second = BlockIdNormalizer::normalize($doc, 42);

        $this->assertSame($first['blocks'][0]['id'], $second['blocks'][0]['id']);
        $this->assertSame(
            $first['blocks'][0]['data']['columns'][0]['blocks'][0]['id'],
            $second['blocks'][0]['data']['columns'][0]['blocks'][0]['id'],
        );
    }
}
