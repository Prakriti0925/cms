<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class AccordionBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'accordion';
    }

    public function label(): string
    {
        return 'Accordion';
    }

    public function view(): string
    {
        return 'theme::blocks.accordion';
    }

    public function category(): string
    {
        return 'Atomic';
    }

    public function icon(): string
    {
        return 'heroicon-o-bars-3-bottom-left';
    }

    public function keywords(): array
    {
        return ['accordion', 'faq', 'collapse', 'toggle', 'atomic'];
    }

    public function defaultData(): array
    {
        return [
            'items' => [
                ['title' => 'First Question', 'open' => true, 'blocks' => [['type' => 'text', 'data' => ['body' => '<p>Answer content goes here.</p>']]]],
                ['title' => 'Second Question', 'open' => false, 'blocks' => [['type' => 'text', 'data' => ['body' => '<p>Second answer goes here.</p>']]]],
            ],
        ];
    }

    public function inspectorFields(): array
    {
        return [
            [
                'name' => 'items',
                'label' => 'Accordion Items',
                'type' => 'repeater',
                'schema' => [
                    ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'placeholder' => 'Question or heading'],
                    ['name' => 'open', 'label' => 'Expanded by Default', 'type' => 'toggle'],
                    ['name' => 'content', 'label' => 'Content', 'type' => 'richtext', 'placeholder' => 'Answer or body...'],
                ],
            ],
        ];
    }
}
