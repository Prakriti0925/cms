<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class ImageBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'image';
    }

    public function label(): string
    {
        return 'Image';
    }

    public function view(): string
    {
        return 'theme::blocks.image';
    }

    public function category(): string
    {
        return 'Media';
    }

    public function icon(): string
    {
        return '🖼';
    }

    public function keywords(): array
    {
        return ['photo', 'picture', 'gallery', 'media'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'media_url', 'label' => 'Image', 'type' => 'media', 'placeholder' => 'https://... or Media Library'],
            ['name' => 'alt', 'label' => 'Alt Text', 'type' => 'text'],
            ['name' => 'aspect_ratio', 'label' => 'Aspect Ratio', 'type' => 'select', 'options' => ['auto' => 'Auto', '16:9' => '16:9', '4:3' => '4:3', '1:1' => '1:1'], 'default' => 'auto'],
            ['name' => 'caption', 'label' => 'Caption', 'type' => 'text'],
        ];
    }

    public function defaultData(): array
    {
        return [
            'media_url' => '',
            'alt' => '',
            'aspect_ratio' => 'auto',
            'caption' => '',
        ];
    }
}
