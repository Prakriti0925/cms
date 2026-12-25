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
            ['name' => 'rows', 'label' => 'Table Rows', 'type' => 'repeater', 'schema' => [
                ['name' => '0', 'label' => 'Column 1', 'type' => 'text'],
                ['name' => '1', 'label' => 'Column 2', 'type' => 'text'],
                ['name' => '2', 'label' => 'Column 3', 'type' => 'text'],
            ]],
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
