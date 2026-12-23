<?php

declare(strict_types=1);

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class BadgeBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'badge';
    }

    public function label(): string
    {
        return 'Badge / Pill';
    }

    public function view(): string
    {
        return 'theme::blocks.badge';
    }

    public function category(): string
    {
        return 'Atomic';
    }

    public function icon(): string
    {
        return 'heroicon-o-tag';
    }

    public function keywords(): array
    {
        return ['badge', 'pill', 'eyebrow', 'kicker', 'tag', 'label'];
    }

    public function defaultData(): array
    {
        return [
            'tag' => 'span',
            'text' => 'New Feature',
            'url' => '',
            'variant' => 'primary',
            'icon_svg' => '',
            'icon_position' => 'left',
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'text', 'label' => 'Text', 'type' => 'text', 'dynamic_tags' => true],
            ['name' => 'tag', 'label' => 'HTML Tag', 'type' => 'select', 'options' => ['span' => '<span>', 'div' => '<div>', 'a' => '<a>']],
            ['name' => 'url', 'label' => 'Link URL (if <a>)', 'type' => 'url', 'dynamic_tags' => true],
            ['name' => 'variant', 'label' => 'Color Token', 'type' => 'select', 'options' => ['primary' => 'Primary', 'surface' => 'Surface', 'accent' => 'Accent', 'outline' => 'Outline']],
            ['name' => 'icon_svg', 'label' => 'Optional SVG Icon', 'type' => 'textarea'],
            ['name' => 'icon_position', 'label' => 'Icon Position', 'type' => 'select', 'options' => ['left' => 'Leading', 'right' => 'Trailing']],
        ];
    }
}
