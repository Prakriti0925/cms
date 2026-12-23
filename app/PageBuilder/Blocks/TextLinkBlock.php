<?php

declare(strict_types=1);

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class TextLinkBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'text_link';
    }

    public function label(): string
    {
        return 'Text Link';
    }

    public function view(): string
    {
        return 'theme::blocks.text-link';
    }

    public function category(): string
    {
        return 'Atomic';
    }

    public function icon(): string
    {
        return 'heroicon-o-link';
    }

    public function keywords(): array
    {
        return ['link', 'anchor', 'text', 'url', 'href'];
    }

    public function defaultData(): array
    {
        return [
            'label' => 'Learn more',
            'url' => '#',
            'open_in_new_tab' => false,
            'nofollow' => false,
            'sponsored' => false,
            'icon_svg' => '',
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'label', 'label' => 'Link Text', 'type' => 'text', 'dynamic_tags' => true],
            ['name' => 'url', 'label' => 'URL', 'type' => 'url', 'dynamic_tags' => true],
            ['name' => 'open_in_new_tab', 'label' => 'Open in new tab', 'type' => 'toggle'],
            ['name' => 'nofollow', 'label' => 'rel="nofollow"', 'type' => 'toggle'],
            ['name' => 'sponsored', 'label' => 'rel="sponsored"', 'type' => 'toggle'],
            ['name' => 'icon_svg', 'label' => 'Optional SVG Icon', 'type' => 'textarea'],
        ];
    }
}
