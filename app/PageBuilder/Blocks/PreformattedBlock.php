<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class PreformattedBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'preformatted';
    }

    public function label(): string
    {
        return 'Preformatted';
    }

    public function view(): string
    {
        return 'theme::blocks.preformatted';
    }

    public function category(): string
    {
        return 'Text';
    }

    public function icon(): string
    {
        return '≡';
    }

    public function keywords(): array
    {
        return ['pre', 'monospace', 'whitespace'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'text', 'label' => 'Preformatted Text', 'type' => 'textarea'],
        ];
    }

    public function defaultData(): array
    {
        return [
            'text' => "Line 1\n  Indented line 2",
        ];
    }
}
