@php
    $provider = ($data['provider'] ?? 'openstreetmap') === 'google' ? 'google' : 'openstreetmap';
    $lat = (float) ($data['lat'] ?? 37.7749);
    $lng = (float) ($data['lng'] ?? -122.4194);
    $title = (string) ($data['title'] ?? 'Location Map');
    $height = preg_match('/^[0-9.]+(?:px|rem|vh)$/i', (string) ($data['height'] ?? '360px')) ? (string) $data['height'] : '360px';

    $delta = 0.02;
    $osmUrl = sprintf(
        'https://www.openstreetmap.org/export/embed.html?bbox=%F,%F,%F,%F&layer=mapnik&marker=%F,%F',
        $lng - $delta, $lat - $delta, $lng + $delta, $lat + $delta, $lat, $lng
    );

    $googleUrl = trim((string) ($data['google_embed_url'] ?? ''));
    $src = ($provider === 'google' && str_starts_with($googleUrl, 'https://www.google.com/maps/embed'))
        ? $googleUrl
        : $osmUrl;
@endphp

<div class="cms-block cms-block--map-embed" style="margin: 1rem 0;">
    <iframe
        src="{{ $src }}"
        title="{{ $title }}"
        loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"
        sandbox="allow-scripts allow-same-origin"
        style="width: 100%; height: {{ $height }}; border: 1px solid var(--cms-color-border, #e2e8f0); border-radius: var(--cms-radius, 0.5rem);"
    ></iframe>
</div>
