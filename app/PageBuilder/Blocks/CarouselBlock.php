<?php

declare(strict_types=1);

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class CarouselBlock extends BlockDefinition
{
    public function type(): string { return 'carousel'; }
    public function label(): string { return 'Carousel / Slider'; }
    public function view(): string { return 'theme::blocks.carousel'; }
    public function category(): string { return 'Pro'; }
    public function icon(): string { return 'heroicon-o-photo'; }
    public function requiresProduct(): ?string { return 'pro-blocks-pack'; }

    public function defaultData(): array
    {
        return [
            'slides' => [
                ['blocks' => [['type' => 'heading', 'data' => ['heading' => 'Slide 1', 'level' => 'h3']]]],
                ['blocks' => [['type' => 'heading', 'data' => ['heading' => 'Slide 2', 'level' => 'h3']]]],
            ],
            'autoplay' => false,
            'loop' => true,
            'show_arrows' => true,
            'show_dots' => true,
        ];
    }

    public function inspectorFields(): array
    {
        return [
            [
                'name' => 'slides',
                'label' => 'Slides',
                'type' => 'repeater',
                'schema' => [
                    ['name' => 'image_url', 'label' => 'Slide Image', 'type' => 'media'],
                    ['name' => 'heading', 'label' => 'Heading', 'type' => 'text', 'placeholder' => 'Slide heading'],
                    ['name' => 'caption', 'label' => 'Caption', 'type' => 'textarea', 'placeholder' => 'Slide caption'],
                    ['name' => 'cta_label', 'label' => 'CTA Label', 'type' => 'text', 'placeholder' => 'Learn more'],
                    ['name' => 'cta_url', 'label' => 'CTA URL', 'type' => 'url', 'placeholder' => 'https://...'],
                ],
            ],
            ['name' => 'autoplay', 'label' => 'Autoplay', 'type' => 'toggle'],
            ['name' => 'loop', 'label' => 'Loop Slides', 'type' => 'toggle'],
            ['name' => 'show_arrows', 'label' => 'Show Arrows', 'type' => 'toggle'],
            ['name' => 'show_dots', 'label' => 'Show Dots', 'type' => 'toggle'],
        ];
    }
}
