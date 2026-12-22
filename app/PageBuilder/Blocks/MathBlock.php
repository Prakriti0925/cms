<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class MathBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'math';
    }

    public function label(): string
    {
        return 'Math';
    }

    public function view(): string
    {
        return 'theme::blocks.math';
    }

    public function category(): string
    {
        return 'Text';
    }

    public function icon(): string
    {
        return '∑';
    }

    public function keywords(): array
    {
        return ['formula', 'equation', 'latex'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'formula', 'label' => 'Formula', 'type' => 'text', 'placeholder' => 'E = mc^2'],
        ];
    }

    public function defaultData(): array
    {
        return [
            'formula' => 'E = mc^2',
        ];
    }
}
