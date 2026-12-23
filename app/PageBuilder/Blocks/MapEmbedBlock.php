<?php

declare(strict_types=1);

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class MapEmbedBlock extends BlockDefinition
{
    public function type(): string { return 'map_embed'; }
    public function label(): string { return 'Map Embed'; }
    public function view(): string { return 'theme::blocks.map-embed'; }
    public function category(): string { return 'Pro'; }
    public function icon(): string { return 'heroicon-o-map-pin'; }
    public function requiresProduct(): ?string { return 'pro-blocks-pack'; }

    public function defaultData(): array
    {
        return [
            'provider' => 'openstreetmap',
            'lat' => '37.7749',
            'lng' => '-122.4194',
            'zoom' => 13,
            'google_embed_url' => '',
            'title' => 'Office Location Map',
            'height' => '360px',
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'provider', 'label' => 'Provider', 'type' => 'select', 'options' => ['openstreetmap' => 'OpenStreetMap (No API Key)', 'google' => 'Google Maps Embed']],
            ['name' => 'title', 'label' => 'Accessible Map Title', 'type' => 'text'],
            ['name' => 'lat', 'label' => 'Latitude', 'type' => 'text'],
            ['name' => 'lng', 'label' => 'Longitude', 'type' => 'text'],
            ['name' => 'zoom', 'label' => 'Zoom (1-18)', 'type' => 'number'],
            ['name' => 'height', 'label' => 'Height', 'type' => 'text', 'placeholder' => '360px'],
        ];
    }
}
