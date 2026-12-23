<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class ButtonBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'button';
    }

    public function label(): string
    {
        return 'Button';
    }

    public function view(): string
    {
        return 'theme::blocks.button';
    }

    public function category(): string
    {
        return 'Atomic';
    }

    public function icon(): string
    {
        return 'heroicon-o-cursor-arrow-rays';
    }

    public function keywords(): array
    {
        return ['button', 'cta', 'link', 'action', 'atomic'];
    }

    public function defaultData(): array
    {
        return [
            'label' => 'Click Here',
            'url' => '#',
            'variant' => 'primary',
            'open_in_new_tab' => false,
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'label', 'label' => 'Label', 'type' => 'text', 'dynamic_tags' => true],
            ['name' => 'url', 'label' => 'Link URL', 'type' => 'url', 'dynamic_tags' => true],
            ['name' => 'variant', 'label' => 'Style Variant', 'type' => 'select', 'options' => ['primary' => 'Primary', 'secondary' => 'Secondary', 'outline' => 'Outline']],
            ['name' => 'open_in_new_tab', 'label' => 'Open in new tab', 'type' => 'toggle'],
        ];
    }
}
