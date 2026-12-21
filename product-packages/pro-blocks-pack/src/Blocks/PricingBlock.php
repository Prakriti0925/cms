<?php

namespace ProBlocksPack\Blocks;

use App\PageBuilder\BlockDefinition;

class PricingBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'pricing';
    }

    public function label(): string
    {
        return 'Pricing Table';
    }

    public function view(): string
    {
        return 'pro-blocks::pricing';
    }

    public function defaultData(): array
    {
        return [
            'heading' => 'Pricing',
            'tiers' => [],
        ];
    }
}
