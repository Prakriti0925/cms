<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class SpacerBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'spacer';
    }

    public function label(): string
    {
        return 'Spacer';
    }

    public function view(): string
    {
        return 'theme::blocks.spacer';
    }

    public function category(): string
    {
        return 'Design';
    }

    public function icon(): string
    {
        return '↕';
    }

    public function keywords(): array
    {
        return ['gap', 'padding', 'space', 'height'];
    }

    public function inspectorFields(): array
    {
        return [
            [
                'name' => 'height',
                'label' => 'Height',
                'type' => 'select',
                'options' => ['1rem' => '1rem', '2rem' => '2rem', '4rem' => '4rem', '6rem' => '6rem'],
                'default' => '2rem',
            ],
        ];
    }

    public function defaultData(): array
    {
        return [
            'height' => '2rem',
        ];
    }
}
