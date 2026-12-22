<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class DetailsBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'details';
    }

    public function label(): string
    {
        return 'Details';
    }

    public function view(): string
    {
        return 'theme::blocks.details';
    }

    public function category(): string
    {
        return 'Text';
    }

    public function icon(): string
    {
        return '▸';
    }

    public function keywords(): array
    {
        return ['accordion', 'faq', 'toggle', 'collapse'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'summary', 'label' => 'Summary Title', 'type' => 'text', 'dynamic_tags' => true],
            ['name' => 'body', 'label' => 'Hidden Content', 'type' => 'richtext'],
        ];
    }

    public function defaultData(): array
    {
        return [
            'summary' => 'Click to expand details',
            'body' => '<p>Hidden details content goes here.</p>',
        ];
    }
}
