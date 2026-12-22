<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class SiteTitleBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'site_title';
    }

    public function label(): string
    {
        return 'Site Title';
    }

    public function view(): string
    {
        return 'theme::blocks.site-title';
    }

    public function category(): string
    {
        return 'Theme';
    }

    public function icon(): string
    {
        return '⌘';
    }

    public function keywords(): array
    {
        return ['brand', 'logo', 'site name'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'heading', 'label' => 'Title', 'type' => 'text', 'dynamic_tags' => true, 'default' => '{{ site.name }}'],
        ];
    }

    public function defaultData(): array
    {
        return [
            'heading' => '{{ site.name }}',
        ];
    }
}
