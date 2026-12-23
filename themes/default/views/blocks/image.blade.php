@php
    $ratio = $data['aspect_ratio'] ?? 'auto';
    $ratioCss = match ($ratio) {
        '16:9' => 'aspect-ratio: 16 / 9; object-fit: cover; width: 100%;',
        '4:3' => 'aspect-ratio: 4 / 3; object-fit: cover; width: 100%;',
        '1:1' => 'aspect-ratio: 1 / 1; object-fit: cover; width: 100%;',
        default => 'max-width: 100%; height: auto;',
    };
@endphp

<figure class="cms-block cms-block--image" style="margin: 1.5rem 0;">
    @if (! empty($data['media_url']))
        <img
            src="{{ $data['media_url'] }}"
            alt="{{ $data['alt'] ?? '' }}"
            style="{{ $ratioCss }} border-radius: var(--cms-radius, 0.375rem); display: block;"
        />
    @elseif ($editorMode ?? false)
        <div style="border: 2px dashed var(--cms-color-border, #cbd5e1); border-radius: 0.5rem; padding: 2rem; text-align: center; color: var(--cms-color-muted, #64748b);">
            <strong>Image</strong>
            <p style="margin: 0.25rem 0 0; font-size: 0.875rem;">Click to upload or choose an image from the Media Library.</p>
        </div>
    @endif
    @if (! empty($data['caption']))
        <figcaption style="margin-top: 0.5rem; font-size: 0.875rem; color: var(--cms-color-muted, #64748b);">
            {{ $data['caption'] }}
        </figcaption>
    @endif
</figure>
