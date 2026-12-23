<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class DivBlock extends BlockDefinition
{
    public const ALLOWED_TAGS = ['div', 'section', 'article', 'header', 'footer', 'main', 'aside'];

    public function type(): string
    {
        return 'div_block';
    }

    public function label(): string
    {
        return 'Div Block';
    }

    public function view(): string
    {
        return 'theme::blocks.div-block';
    }

    public function category(): string
    {
        return 'Atomic';
    }

    public function icon(): string
    {
        return 'heroicon-o-square-2-stack';
    }

    public function keywords(): array
    {
        return ['div', 'container', 'wrapper', 'section', 'atomic', 'box'];
    }

    public function defaultData(): array
    {
        return [
            'tag' => 'div',
            'blocks' => [],
        ];
    }

    public function inspectorFields(): array
    {
        return [
            [
                'name' => 'tag',
                'label' => 'HTML Tag',
                'type' => 'select',
                'options' => [
                    'div' => '<div>',
                    'section' => '<section>',
                    'article' => '<article>',
                    'header' => '<header>',
                    'footer' => '<footer>',
                    'main' => '<main>',
                    'aside' => '<aside>',
                ],
            ],
        ];
    }
}
