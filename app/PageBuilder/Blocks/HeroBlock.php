<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class HeroBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'hero';
    }

    public function label(): string
    {
        return 'Hero';
    }

    public function view(): string
    {
        return 'theme::blocks.hero';
    }

    public function defaultData(): array
    {
        return [
            'eyebrow' => '',
            'heading' => 'Welcome',
            'subheading' => '',
            'cta_label' => '',
            'cta_url' => '',
        ];
    }
}
