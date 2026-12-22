<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class PostListBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'post_list';
    }

    public function label(): string
    {
        return 'Latest Posts';
    }

    public function view(): string
    {
        return 'theme::blocks.post-list';
    }

    public function category(): string
    {
        return 'Theme';
    }

    public function icon(): string
    {
        return '📰';
    }

    public function keywords(): array
    {
        return ['blog', 'articles', 'query', 'feed'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'heading', 'label' => 'Section Heading', 'type' => 'text', 'dynamic_tags' => true],
            ['name' => 'limit', 'label' => 'Number of Posts', 'type' => 'number', 'default' => 3],
        ];
    }

    public function defaultData(): array
    {
        return [
            'heading' => 'Latest Posts',
            'limit' => 3,
        ];
    }
}
