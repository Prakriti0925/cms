<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class EmbedBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'embed';
    }

    public function label(): string
    {
        return 'Embed';
    }

    public function view(): string
    {
        return 'theme::blocks.embed';
    }

    public function category(): string
    {
        return 'Embeds';
    }

    public function icon(): string
    {
        return '⛓';
    }

    public function keywords(): array
    {
        return ['youtube', 'vimeo', 'iframe', 'video'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'embed_url', 'label' => 'Embed URL (YouTube / Vimeo)', 'type' => 'url', 'placeholder' => 'https://www.youtube.com/embed/...'],
            ['name' => 'caption', 'label' => 'Caption', 'type' => 'text'],
        ];
    }

    public function defaultData(): array
    {
        return [
            'embed_url' => '',
            'caption' => '',
        ];
    }
}
