@php
    $rawUrl = is_string($data['embed_url'] ?? null) ? trim($data['embed_url']) : '';
    $host = strtolower((string) parse_url($rawUrl, PHP_URL_HOST));
    $allowedHosts = ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'player.vimeo.com', 'vimeo.com'];
    $isSafeEmbed = str_starts_with(strtolower($rawUrl), 'https://') && in_array($host, $allowedHosts, true);
@endphp

<figure class="cms-block cms-block--embed" style="margin: 1.5rem 0;">
    @if ($isSafeEmbed)
        <div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: var(--cms-radius, 0.375rem);">
            <iframe
                src="{{ $rawUrl }}"
                title="Embedded media"
                sandbox="allow-scripts allow-same-origin allow-presentation"
                loading="lazy"
                style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0;"
            ></iframe>
        </div>
    @else
        <div style="border: 2px dashed var(--cms-color-border, #cbd5e1); border-radius: 0.5rem; padding: 1.5rem; text-align: center; color: var(--cms-color-muted, #64748b);">
            <strong>Embed</strong> — Paste an HTTPS YouTube or Vimeo embed URL in the inspector.
        </div>
    @endif
    @if (! empty($data['caption']))
        <figcaption style="margin-top: 0.375rem; font-size: 0.875rem; color: var(--cms-color-muted, #64748b);">{{ $data['caption'] }}</figcaption>
    @endif
</figure>
