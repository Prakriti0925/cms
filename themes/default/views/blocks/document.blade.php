@php
    $safeUrl = app(\App\PageBuilder\HtmlSanitizer::class)->sanitizeUrl($data['media_url'] ?? null);
@endphp

<div class="cms-block cms-block--document" style="margin: 1.25rem 0; padding: 1rem; border: 1px solid var(--cms-color-border, #e2e8f0); border-radius: var(--cms-radius, 0.375rem); display: flex; align-items: center; justify-content: space-between; gap: 1rem;">
    <span style="font-weight: 600;">{{ $data['label'] ?? 'Document' }}</span>
    @if ($safeUrl)
        <a href="{{ $safeUrl }}" download style="padding: 0.45rem 0.9rem; background: var(--cms-color-primary, #1d4ed8); color: var(--cms-color-primary-contrast, #fff); border-radius: 0.375rem; text-decoration: none; font-size: 0.875rem;">Download</a>
    @else
        <span style="font-size: 0.875rem; color: var(--cms-color-muted, #64748b);">No file attached</span>
    @endif
</div>
