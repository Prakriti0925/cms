<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class TextBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'text';
    }

    public function label(): string
    {
        return 'Text';
    }

    public function view(): string
    {
        return 'theme::blocks.text';
    }

    public function defaultData(): array
    {
        return [
            'heading' => '',
            'body' => '',
        ];
    }
}
