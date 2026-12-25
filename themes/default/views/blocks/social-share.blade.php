@php
    $shareUrl = urlencode(url()->current());
    $sharePage = $context['page'] ?? null;
    $sharePost = $context['post'] ?? null;
    $shareTitle = urlencode((string) (($sharePost?->title ?? $sharePage?->title) ?? config('app.name', 'CMS')));
    $label = (string) ($data['label'] ?? 'Share:');
@endphp

<div class="cms-block cms-block--social-share" x-data="{ copied: false }" style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin: 1rem 0; font-size: 0.8125rem;">
    @if ($label !== '')
        <span style="font-weight: 600; color: var(--cms-color-muted, #64748b);">{{ $label }}</span>
    @endif
    @if (! empty($data['show_x']))
        <a href="https://twitter.com/intent/tweet?url={{ $shareUrl }}&text={{ $shareTitle }}" target="_blank" rel="noopener noreferrer" style="padding: 0.3rem 0.65rem; border: 1px solid var(--cms-color-border, #e2e8f0); border-radius: 0.375rem; text-decoration: none; color: inherit;">X</a>
    @endif
    @if (! empty($data['show_linkedin']))
        <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ $shareUrl }}" target="_blank" rel="noopener noreferrer" style="padding: 0.3rem 0.65rem; border: 1px solid var(--cms-color-border, #e2e8f0); border-radius: 0.375rem; text-decoration: none; color: inherit;">LinkedIn</a>
    @endif
    @if (! empty($data['show_facebook']))
        <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener noreferrer" style="padding: 0.3rem 0.65rem; border: 1px solid var(--cms-color-border, #e2e8f0); border-radius: 0.375rem; text-decoration: none; color: inherit;">Facebook</a>
    @endif
    @if (! empty($data['show_whatsapp']))
        <a href="https://wa.me/?text={{ $shareTitle }}%20{{ $shareUrl }}" target="_blank" rel="noopener noreferrer" style="padding: 0.3rem 0.65rem; border: 1px solid var(--cms-color-border, #e2e8f0); border-radius: 0.375rem; text-decoration: none; color: inherit;">WhatsApp</a>
    @endif
    @if (! empty($data['show_email']))
        <a href="mailto:?subject={{ $shareTitle }}&body={{ $shareUrl }}" style="padding: 0.3rem 0.65rem; border: 1px solid var(--cms-color-border, #e2e8f0); border-radius: 0.375rem; text-decoration: none; color: inherit;">Email</a>
    @endif
    @if (! empty($data['show_copy']))
        <button
            type="button"
            @click="navigator.clipboard?.writeText(window.location.href); copied = true; setTimeout(() => copied = false, 2000)"
            style="padding: 0.3rem 0.65rem; border: 1px solid var(--cms-color-border, #e2e8f0); border-radius: 0.375rem; background: transparent; cursor: pointer; color: inherit;"
        >
            <span x-show="!copied">Copy Link</span>
            <span x-show="copied" x-cloak>Copied!</span>
        </button>
    @endif
</div>
