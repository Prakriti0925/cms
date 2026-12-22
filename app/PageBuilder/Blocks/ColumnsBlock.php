<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class ColumnsBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'columns';
    }

    public function label(): string
    {
        return 'Columns';
    }

    public function view(): string
    {
        return 'theme::blocks.columns';
    }

    public function category(): string
    {
        return 'Design';
    }

    public function icon(): string
    {
        return '⫼';
    }

    public function keywords(): array
    {
        return ['grid', 'row', 'layout', '2 column', '3 column'];
    }

    public function inspectorFields(): array
    {
        return [
            [
                'name' => 'layout',
                'label' => 'Column Layout',
                'type' => 'select',
                'options' => [
                    '50_50' => '2 Columns (50/50)',
                    '66_33' => '2 Columns (66/33)',
                    '33_33_33' => '3 Columns (33/33/33)',
                ],
                'default' => '50_50',
            ],
        ];
    }

    public function defaultData(): array
    {
        return [
            'layout' => '50_50',
            'columns' => [
                ['blocks' => [['type' => 'text', 'schema_version' => 1, 'data' => ['body' => '<p>Column 1 content</p>']]]],
                ['blocks' => [['type' => 'text', 'schema_version' => 1, 'data' => ['body' => '<p>Column 2 content</p>']]]],
            ],
        ];
    }
}
