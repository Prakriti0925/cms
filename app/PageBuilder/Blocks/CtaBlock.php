<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class CtaBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'cta';
    }

    public function label(): string
    {
        return 'CTA';
    }

    public function view(): string
    {
        return 'theme::blocks.cta';
    }

    public function category(): string
    {
        return 'Design';
    }

    public function icon(): string
    {
        return '⚡';
    }

    public function keywords(): array
    {
        return ['call to action', 'conversion', 'banner'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'heading', 'label' => 'Heading', 'type' => 'text', 'dynamic_tags' => true],
            ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ['name' => 'button_label', 'label' => 'Button Label', 'type' => 'text'],
            ['name' => 'button_url', 'label' => 'Button URL', 'type' => 'url'],
        ];
    }

    public function defaultData(): array
    {
        return [
            'heading' => 'Ready to get started?',
            'description' => '',
            'button_label' => 'Get Started',
            'button_url' => '/',
        ];
    }
}
