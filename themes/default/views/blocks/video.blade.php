<figure class="cms-block cms-block--video" style="margin: 1.25rem 0;">
    @if (! empty($data['media_url']))
        <video controls src="{{ $data['media_url'] }}" style="width: 100%; border-radius: var(--cms-radius, 0.375rem);"></video>
    @else
        <div style="border: 2px dashed var(--cms-color-border, #cbd5e1); border-radius: 0.5rem; padding: 1.5rem; text-align: center; color: var(--cms-color-muted, #64748b);">
            <strong>Video</strong> — Add a video URL or choose from Media Library.
        </div>
    @endif
    @if (! empty($data['caption']))
        <figcaption style="margin-top: 0.375rem; font-size: 0.875rem; color: var(--cms-color-muted, #64748b);">{{ $data['caption'] }}</figcaption>
    @endif
</figure>
