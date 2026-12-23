<?php

declare(strict_types=1);

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class StarRatingBlock extends BlockDefinition
{
    public function type(): string { return 'star_rating'; }
    public function label(): string { return 'Star Rating / Review'; }
    public function view(): string { return 'theme::blocks.star-rating'; }
    public function category(): string { return 'Pro'; }
    public function icon(): string { return 'heroicon-o-star'; }
    public function requiresProduct(): ?string { return 'pro-blocks-pack'; }

    public function defaultData(): array
    {
        return [
            'rating' => 4.5,
            'review_count' => 128,
            'item_name' => 'Agency CMS',
            'filled_color' => '#f59e0b',
            'unfilled_color' => '#cbd5e1',
            'emit_schema' => true,
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'rating', 'label' => 'Rating (0.0 – 5.0)', 'type' => 'number'],
            ['name' => 'review_count', 'label' => 'Review Count', 'type' => 'number'],
            ['name' => 'item_name', 'label' => 'Reviewed Item Name', 'type' => 'text', 'dynamic_tags' => true],
            ['name' => 'emit_schema', 'label' => 'Emit AggregateRating JSON-LD', 'type' => 'toggle'],
        ];
    }
}
