<?php

declare(strict_types=1);

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class MetaBarBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'meta_bar';
    }

    public function label(): string
    {
        return 'Meta Data Bar';
    }

    public function view(): string
    {
        return 'theme::blocks.meta-bar';
    }

    public function category(): string
    {
        return 'Theme';
    }

    public function icon(): string
    {
        return 'heroicon-o-calendar';
    }

    public function keywords(): array
    {
        return ['meta', 'author', 'date', 'read time', 'byline', 'blog'];
    }

    public function defaultData(): array
    {
        return [
            'show_author' => true,
            'show_published' => true,
            'show_updated' => false,
            'show_read_time' => true,
            'show_taxonomy' => true,
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'show_author', 'label' => 'Show Author', 'type' => 'toggle'],
            ['name' => 'show_published', 'label' => 'Show Publish Date', 'type' => 'toggle'],
            ['name' => 'show_updated', 'label' => 'Show Updated Date', 'type' => 'toggle'],
            ['name' => 'show_read_time', 'label' => 'Show Read Time', 'type' => 'toggle'],
            ['name' => 'show_taxonomy', 'label' => 'Show Category/Tag Pills', 'type' => 'toggle'],
        ];
    }
}
