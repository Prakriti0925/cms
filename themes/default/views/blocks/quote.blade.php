@php
    $isEditor = (bool) ($editorMode ?? false);
@endphp
<blockquote class="cms-block cms-block--quote" style="margin: 1.5rem 0; padding: 1rem 1.5rem; border-left: 4px solid var(--cms-color-primary, #1d4ed8); background: var(--cms-color-surface, #f8fafc);">
    <p style="margin: 0; font-style: italic;" @if ($isEditor) data-cms-editable="quote" data-cms-editable-type="text" @endif>{{ $data['quote'] ?? '' }}</p>
    @if (! empty($data['citation']))
        <footer style="margin-top: 0.5rem; font-size: 0.875rem; color: var(--cms-color-muted, #64748b);" @if ($isEditor) data-cms-editable="citation" data-cms-editable-type="text" @endif>
            &mdash; {{ $data['citation'] }}
        </footer>
    @endif
</blockquote>
