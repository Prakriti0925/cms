<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class ListBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'list';
    }

    public function label(): string
    {
        return 'List';
    }

    public function view(): string
    {
        return 'theme::blocks.list';
    }

    public function category(): string
    {
        return 'Text';
    }

    public function icon(): string
    {
        return '•';
    }

    public function keywords(): array
    {
        return ['bullet', 'ordered', 'ul', 'ol'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'ordered', 'label' => 'Ordered List (1, 2, 3)', 'type' => 'toggle', 'default' => false],
            ['name' => 'items', 'label' => 'List Items', 'type' => 'repeater', 'schema' => [['name' => 'value', 'label' => 'Item', 'type' => 'text']]],
        ];
    }

    public function defaultData(): array
    {
        return [
            'ordered' => false,
            'items' => ['First item', 'Second item'],
        ];
    }
}
