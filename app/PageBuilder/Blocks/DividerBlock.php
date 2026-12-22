<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class DividerBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'divider';
    }

    public function label(): string
    {
        return 'Divider';
    }

    public function view(): string
    {
        return 'theme::blocks.divider';
    }

    public function category(): string
    {
        return 'Design';
    }

    public function icon(): string
    {
        return '—';
    }

    public function keywords(): array
    {
        return ['hr', 'line', 'separator', 'rule'];
    }

    public function inspectorFields(): array
    {
        return [
            [
                'name' => 'style',
                'label' => 'Line Style',
                'type' => 'select',
                'options' => ['solid' => 'Solid', 'dashed' => 'Dashed', 'dotted' => 'Dotted'],
                'default' => 'solid',
            ],
        ];
    }

    public function defaultData(): array
    {
        return [
            'style' => 'solid',
        ];
    }
}
