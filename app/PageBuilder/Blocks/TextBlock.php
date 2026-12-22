<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class TextBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'text';
    }

    public function label(): string
    {
        return 'Paragraph';
    }

    public function view(): string
    {
        return 'theme::blocks.text';
    }

    public function category(): string
    {
        return 'Text';
    }

    public function icon(): string
    {
        return '¶';
    }

    public function keywords(): array
    {
        return ['paragraph', 'copy', 'rich text', 'content'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'heading', 'label' => 'Optional Heading', 'type' => 'text', 'dynamic_tags' => true],
            ['name' => 'body', 'label' => 'Body', 'type' => 'richtext', 'dynamic_tags' => true],
        ];
    }

    public function defaultData(): array
    {
        return [
            'heading' => '',
            'body' => '<p>Start writing your paragraph...</p>',
        ];
    }
}
