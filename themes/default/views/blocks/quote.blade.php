<blockquote class="cms-block cms-block--quote" style="margin: 1.5rem 0; padding: 1rem 1.5rem; border-left: 4px solid var(--cms-color-primary, #1d4ed8); background: var(--cms-color-surface, #f8fafc);">
    <p style="margin: 0; font-style: italic;">{{ $data['quote'] ?? '' }}</p>
    @if (! empty($data['citation']))
        <footer style="margin-top: 0.5rem; font-size: 0.875rem; color: var(--cms-color-muted, #64748b);">
            &mdash; {{ $data['citation'] }}
        </footer>
    @endif
</blockquote>
