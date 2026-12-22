<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class TableBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'table';
    }

    public function label(): string
    {
        return 'Table';
    }

    public function view(): string
    {
        return 'theme::blocks.table';
    }

    public function category(): string
    {
        return 'Text';
    }

    public function icon(): string
    {
        return '▦';
    }

    public function keywords(): array
    {
        return ['grid', 'data', 'comparison', 'pricing'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'headers', 'label' => 'Column Headers', 'type' => 'repeater', 'schema' => [['name' => 'value', 'label' => 'Header', 'type' => 'text']]],
        ];
    }

    public function defaultData(): array
    {
        return [
            'headers' => ['Feature', 'Starter', 'Pro'],
            'rows' => [
                ['Pages', 'Unlimited', 'Unlimited'],
                ['Extensions', 'Core', 'All Packs'],
            ],
        ];
    }
}
