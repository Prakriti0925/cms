<?php

namespace ProBlocksPack\Blocks;

use App\PageBuilder\BlockDefinition;

class FaqBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'faq';
    }

    public function label(): string
    {
        return 'FAQ Accordion';
    }

    public function view(): string
    {
        return 'pro-blocks::faq';
    }

    public function defaultData(): array
    {
        return [
            'heading' => 'Frequently Asked Questions',
            'items' => [],
        ];
    }
}
