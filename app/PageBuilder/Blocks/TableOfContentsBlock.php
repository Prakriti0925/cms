<?php

declare(strict_types=1);

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class TableOfContentsBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'table_of_contents';
    }

    public function label(): string
    {
        return 'Table of Contents';
    }

    public function view(): string
    {
        return 'theme::blocks.table-of-contents';
    }

    public function category(): string
    {
        return 'Theme';
    }

    public function icon(): string
    {
        return 'heroicon-o-list-bullet';
    }

    public function keywords(): array
    {
        return ['toc', 'table of contents', 'headings', 'outline', 'jump links'];
    }

    public function defaultData(): array
    {
        return [
            'title' => 'On this page',
            'max_depth' => 'h3',
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'title', 'label' => 'Title', 'type' => 'text'],
            ['name' => 'max_depth', 'label' => 'Max Heading Depth', 'type' => 'select', 'options' => ['h2' => 'H2 only', 'h3' => 'H2 – H3', 'h4' => 'H2 – H4']],
        ];
    }
}
