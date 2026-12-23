<?php

declare(strict_types=1);

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class BreadcrumbsBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'breadcrumbs';
    }

    public function label(): string
    {
        return 'Breadcrumbs';
    }

    public function view(): string
    {
        return 'theme::blocks.breadcrumbs';
    }

    public function category(): string
    {
        return 'Theme';
    }

    public function icon(): string
    {
        return 'heroicon-o-chevron-right';
    }

    public function keywords(): array
    {
        return ['breadcrumbs', 'trail', 'navigation', 'seo', 'json-ld'];
    }

    public function defaultData(): array
    {
        return [
            'separator' => '/',
            'show_home' => true,
            'home_label' => 'Home',
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'separator', 'label' => 'Separator', 'type' => 'text', 'placeholder' => '/ or ›'],
            ['name' => 'show_home', 'label' => 'Show Home', 'type' => 'toggle'],
            ['name' => 'home_label', 'label' => 'Home Label', 'type' => 'text'],
        ];
    }
}
