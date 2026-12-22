<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class HeadingBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'heading';
    }

    public function label(): string
    {
        return 'Heading';
    }

    public function view(): string
    {
        return 'theme::blocks.heading';
    }

    public function category(): string
    {
        return 'Text';
    }

    public function icon(): string
    {
        return 'H';
    }

    public function keywords(): array
    {
        return ['title', 'h1', 'h2', 'h3', 'subheading'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'heading', 'label' => 'Heading Text', 'type' => 'text', 'dynamic_tags' => true],
            ['name' => 'level', 'label' => 'Level', 'type' => 'select', 'options' => ['h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3'], 'default' => 'h2'],
        ];
    }

    public function defaultData(): array
    {
        return [
            'level' => 'h2',
            'heading' => 'New Heading',
        ];
    }
}
