<?php

namespace ProBlocksPack\Blocks;

use App\PageBuilder\BlockDefinition;

class HeroVariantBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'hero_split';
    }

    public function label(): string
    {
        return 'Split Hero';
    }

    public function view(): string
    {
        return 'pro-blocks::hero-split';
    }

    public function defaultData(): array
    {
        return [
            'heading' => 'Build Faster',
            'subheading' => '',
            'media_url' => '',
            'cta_label' => 'Get Started',
            'cta_url' => '/',
        ];
    }
}
