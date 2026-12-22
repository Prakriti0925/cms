<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class AudioBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'audio';
    }

    public function label(): string
    {
        return 'Audio';
    }

    public function view(): string
    {
        return 'theme::blocks.audio';
    }

    public function category(): string
    {
        return 'Media';
    }

    public function icon(): string
    {
        return '♪';
    }

    public function keywords(): array
    {
        return ['podcast', 'mp3', 'sound', 'music'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'media_url', 'label' => 'Audio File', 'type' => 'media'],
            ['name' => 'caption', 'label' => 'Caption', 'type' => 'text'],
        ];
    }

    public function defaultData(): array
    {
        return [
            'media_url' => '',
            'caption' => '',
        ];
    }
}
