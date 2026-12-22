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

    public function category(): string
    {
        return 'Design';
    }

    public function icon(): string
    {
        return '★';
    }

    public function keywords(): array
    {
        return ['banner', 'header', 'jumbotron', 'landing'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'eyebrow', 'label' => 'Eyebrow', 'type' => 'text'],
            ['name' => 'heading', 'label' => 'Heading', 'type' => 'text', 'dynamic_tags' => true],
            ['name' => 'subheading', 'label' => 'Subheading', 'type' => 'textarea', 'dynamic_tags' => true],
            ['name' => 'cta_label', 'label' => 'CTA Button Label', 'type' => 'text'],
            ['name' => 'cta_url', 'label' => 'CTA Button URL', 'type' => 'url'],
        ];
    }

    public function defaultData(): array
    {
        return [
            'eyebrow' => 'Featured',
            'heading' => '{{ page.title | "Welcome" }}',
            'subheading' => 'Built in Visual Page Builder.',
            'cta_label' => 'Learn More',
            'cta_url' => '/',
        ];
    }
}
