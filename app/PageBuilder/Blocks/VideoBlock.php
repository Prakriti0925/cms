<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class VideoBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'video';
    }

    public function label(): string
    {
        return 'Video';
    }

    public function view(): string
    {
        return 'theme::blocks.video';
    }

    public function category(): string
    {
        return 'Media';
    }

    public function icon(): string
    {
        return '▶';
    }

    public function keywords(): array
    {
        return ['mp4', 'movie', 'clip'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'media_url', 'label' => 'Video File', 'type' => 'media'],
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
