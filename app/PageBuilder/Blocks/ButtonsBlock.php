<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class ButtonsBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'buttons';
    }

    public function label(): string
    {
        return 'Buttons';
    }

    public function view(): string
    {
        return 'theme::blocks.buttons';
    }

    public function category(): string
    {
        return 'Design';
    }

    public function icon(): string
    {
        return '▭';
    }

    public function keywords(): array
    {
        return ['button', 'link', 'action', 'cta'];
    }

    public function inspectorFields(): array
    {
        return [
            [
                'name' => 'buttons',
                'label' => 'Buttons',
                'type' => 'repeater',
                'schema' => [
                    ['name' => 'label', 'label' => 'Label', 'type' => 'text'],
                    ['name' => 'url', 'label' => 'URL', 'type' => 'url'],
                    ['name' => 'variant', 'label' => 'Style', 'type' => 'select', 'options' => ['primary' => 'Primary', 'outline' => 'Outline']],
                ],
            ],
        ];
    }

    public function defaultData(): array
    {
        return [
            'buttons' => [
                ['label' => 'Primary Action', 'url' => '/', 'variant' => 'primary'],
            ],
        ];
    }
}
