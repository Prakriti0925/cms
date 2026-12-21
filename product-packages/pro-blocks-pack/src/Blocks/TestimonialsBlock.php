<?php

namespace ProBlocksPack\Blocks;

use App\PageBuilder\BlockDefinition;

class TestimonialsBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'testimonials';
    }

    public function label(): string
    {
        return 'Testimonials';
    }

    public function view(): string
    {
        return 'pro-blocks::testimonials';
    }

    public function defaultData(): array
    {
        return [
            'heading' => 'What Customers Say',
            'quotes' => [],
        ];
    }
}
