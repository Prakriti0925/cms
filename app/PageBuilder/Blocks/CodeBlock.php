<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class CodeBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'code';
    }

    public function label(): string
    {
        return 'Code';
    }

    public function view(): string
    {
        return 'theme::blocks.code';
    }

    public function category(): string
    {
        return 'Text';
    }

    public function icon(): string
    {
        return '</>';
    }

    public function keywords(): array
    {
        return ['snippet', 'source', 'programming'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'language', 'label' => 'Language', 'type' => 'text', 'default' => 'php'],
            ['name' => 'code', 'label' => 'Code', 'type' => 'textarea'],
        ];
    }

    public function defaultData(): array
    {
        return [
            'language' => 'php',
            'code' => "<?php\n\necho 'Hello CMS';",
        ];
    }
}
