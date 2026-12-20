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
        return 'Call to Action';
    }

    public function view(): string
    {
        return 'theme::blocks.cta';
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
