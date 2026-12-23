<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class FlexboxBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'flexbox';
    }

    public function label(): string
    {
        return 'Flexbox';
    }

    public function view(): string
    {
        return 'theme::blocks.flexbox';
    }

    public function category(): string
    {
        return 'Atomic';
    }

    public function icon(): string
    {
        return 'heroicon-o-view-columns';
    }

    public function keywords(): array
    {
        return ['flex', 'flexbox', 'row', 'column', 'layout', 'container', 'atomic'];
    }

    public function defaultData(): array
    {
        return [
            'direction' => 'row',
            'wrap' => 'wrap',
            'justify' => 'flex-start',
            'align' => 'stretch',
            'gap' => '1rem',
            'blocks' => [],
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'direction', 'label' => 'Direction', 'type' => 'select', 'options' => ['row' => 'Row', 'column' => 'Column', 'row-reverse' => 'Row Reverse', 'column-reverse' => 'Column Reverse']],
            ['name' => 'wrap', 'label' => 'Wrap', 'type' => 'select', 'options' => ['wrap' => 'Wrap', 'nowrap' => 'No Wrap']],
            ['name' => 'justify', 'label' => 'Justify Content', 'type' => 'select', 'options' => ['flex-start' => 'Start', 'center' => 'Center', 'flex-end' => 'End', 'space-between' => 'Space Between', 'space-around' => 'Space Around']],
            ['name' => 'align', 'label' => 'Align Items', 'type' => 'select', 'options' => ['stretch' => 'Stretch', 'flex-start' => 'Start', 'center' => 'Center', 'flex-end' => 'End']],
            ['name' => 'gap', 'label' => 'Gap', 'type' => 'text', 'placeholder' => '1rem'],
        ];
    }
}
