<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class QuoteBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'quote';
    }

    public function label(): string
    {
        return 'Quote';
    }

    public function view(): string
    {
        return 'theme::blocks.quote';
    }

    public function category(): string
    {
        return 'Text';
    }

    public function icon(): string
    {
        return '“';
    }

    public function keywords(): array
    {
        return ['blockquote', 'testimonial', 'citation'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'quote', 'label' => 'Quote Text', 'type' => 'textarea', 'dynamic_tags' => true],
            ['name' => 'citation', 'label' => 'Citation', 'type' => 'text', 'placeholder' => 'Author or source'],
        ];
    }

    public function defaultData(): array
    {
        return [
            'quote' => 'Design is how it works.',
            'citation' => '',
        ];
    }
}
