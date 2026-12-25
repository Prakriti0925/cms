<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class TabsBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'tabs';
    }

    public function label(): string
    {
        return 'Tabs';
    }

    public function view(): string
    {
        return 'theme::blocks.tabs';
    }

    public function category(): string
    {
        return 'Atomic';
    }

    public function icon(): string
    {
        return 'heroicon-o-folder';
    }

    public function keywords(): array
    {
        return ['tabs', 'switcher', 'panels', 'interactive', 'atomic'];
    }

    public function defaultData(): array
    {
        return [
            'tabs' => [
                ['title' => 'Tab 1', 'blocks' => [['type' => 'text', 'data' => ['body' => '<p>First tab content.</p>']]]],
                ['title' => 'Tab 2', 'blocks' => [['type' => 'text', 'data' => ['body' => '<p>Second tab content.</p>']]]],
            ],
        ];
    }

    public function inspectorFields(): array
    {
        return [
            [
                'name' => 'tabs',
                'label' => 'Tabs',
                'type' => 'repeater',
                'schema' => [
                    ['name' => 'title', 'label' => 'Tab Label', 'type' => 'text', 'placeholder' => 'Tab title'],
                    ['name' => 'content', 'label' => 'Content', 'type' => 'richtext', 'placeholder' => 'Tab content...'],
                ],
            ],
        ];
    }
}
