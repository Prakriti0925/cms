<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class LoopGridBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'loop_grid';
    }

    public function label(): string
    {
        return 'Loop Grid';
    }

    public function view(): string
    {
        return 'theme::blocks.loop-grid';
    }

    public function category(): string
    {
        return 'Theme';
    }

    public function icon(): string
    {
        return 'heroicon-o-squares-2x2';
    }

    public function keywords(): array
    {
        return ['loop', 'grid', 'query', 'posts', 'pages', 'archive', 'cards'];
    }

    public function defaultData(): array
    {
        return [
            'source' => 'posts',
            'category_slug' => '',
            'tag_slug' => '',
            'sort' => 'latest',
            'limit' => 6,
            'columns' => 3,
            'empty_message' => 'No items found.',
            'template_id' => null,
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'source', 'label' => 'Content Source', 'type' => 'select', 'options' => ['posts' => 'Posts', 'pages' => 'Pages']],
            ['name' => 'category_slug', 'label' => 'Category Slug (optional)', 'type' => 'text'],
            ['name' => 'tag_slug', 'label' => 'Tag Slug (optional)', 'type' => 'text'],
            ['name' => 'sort', 'label' => 'Sort Order', 'type' => 'select', 'options' => ['latest' => 'Latest', 'oldest' => 'Oldest', 'title_asc' => 'Title A–Z']],
            ['name' => 'limit', 'label' => 'Max Items (1–24)', 'type' => 'number'],
            ['name' => 'columns', 'label' => 'Columns (1–4)', 'type' => 'number'],
            ['name' => 'empty_message', 'label' => 'Empty State Message', 'type' => 'text'],
        ];
    }
}
