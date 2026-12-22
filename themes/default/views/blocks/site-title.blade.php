<div class="cms-block cms-block--site-title" style="margin: 1rem 0;">
    <a href="{{ url('/') }}" style="font-size: 1.5rem; font-weight: 800; color: var(--cms-color-text, #0f172a); text-decoration: none;">
        {{ $data['heading'] ?? config('app.name', 'CMS') }}
    </a>
</div>
