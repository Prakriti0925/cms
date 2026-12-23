<?php

declare(strict_types=1);

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class CalloutBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'callout';
    }

    public function label(): string
    {
        return 'Callout / Alert';
    }

    public function view(): string
    {
        return 'theme::blocks.callout';
    }

    public function category(): string
    {
        return 'Atomic';
    }

    public function icon(): string
    {
        return 'heroicon-o-information-circle';
    }

    public function keywords(): array
    {
        return ['callout', 'alert', 'notice', 'banner', 'info', 'warning'];
    }

    public function defaultData(): array
    {
        return [
            'variant' => 'info',
            'title' => 'Heads up',
            'body' => '<p>Important information for your readers.</p>',
            'dismissible' => false,
            'icon_svg' => '',
            'blocks' => [],
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'variant', 'label' => 'Variant', 'type' => 'select', 'options' => ['info' => 'Info', 'success' => 'Success', 'warning' => 'Warning', 'danger' => 'Danger']],
            ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'dynamic_tags' => true],
            ['name' => 'body', 'label' => 'Body', 'type' => 'richtext'],
            ['name' => 'dismissible', 'label' => 'Dismissible', 'type' => 'toggle'],
            ['name' => 'icon_svg', 'label' => 'Optional SVG Icon', 'type' => 'textarea'],
        ];
    }
}
