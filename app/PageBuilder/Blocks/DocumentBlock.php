<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class DocumentBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'document';
    }

    public function label(): string
    {
        return 'Document';
    }

    public function view(): string
    {
        return 'theme::blocks.document';
    }

    public function category(): string
    {
        return 'Media';
    }

    public function icon(): string
    {
        return '📄';
    }

    public function keywords(): array
    {
        return ['file', 'pdf', 'download', 'attachment'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'label', 'label' => 'Document Label', 'type' => 'text', 'default' => 'Download Document'],
            ['name' => 'media_url', 'label' => 'File', 'type' => 'media'],
        ];
    }

    public function defaultData(): array
    {
        return [
            'media_url' => '',
            'label' => 'Download Document',
        ];
    }
}
