<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class GridBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'grid';
    }

    public function label(): string
    {
        return 'Grid';
    }

    public function view(): string
    {
        return 'theme::blocks.grid';
    }

    public function category(): string
    {
        return 'Atomic';
    }

    public function icon(): string
    {
        return 'heroicon-o-squares-2x2';
    }

    public function keywords(): array
    {
        return ['grid', 'columns', 'layout', 'container', 'atomic'];
    }

    public function defaultData(): array
    {
        return [
            'columns' => 'repeat(3, minmax(0, 1fr))',
            'gap' => '1.5rem',
            'blocks' => [],
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'columns', 'label' => 'Grid Columns', 'type' => 'select', 'options' => [
                'repeat(2, minmax(0, 1fr))' => '2 Equal Columns',
                'repeat(3, minmax(0, 1fr))' => '3 Equal Columns',
                'repeat(4, minmax(0, 1fr))' => '4 Equal Columns',
                '2fr 1fr' => '2/3 + 1/3',
                '1fr 2fr' => '1/3 + 2/3',
            ]],
            ['name' => 'gap', 'label' => 'Gap', 'type' => 'text', 'placeholder' => '1.5rem'],
        ];
    }
}
