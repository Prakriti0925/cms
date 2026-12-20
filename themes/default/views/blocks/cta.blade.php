<section class="cms-block cms-block--cta" style="padding: 2rem; margin: 1.5rem 0; background: var(--cms-color-surface); border: 1px solid var(--cms-color-border); border-radius: 0.5rem;">
    @if (! empty($data['heading']))
        <h2 style="font-size: 1.5rem; margin-bottom: 0.5rem;">{{ $data['heading'] }}</h2>
    @endif
    @if (! empty($data['description']))
        <p style="color: var(--cms-color-muted); margin-bottom: 1.25rem;">{{ $data['description'] }}</p>
    @endif
    @if (! empty($data['button_label']) && ! empty($data['button_url']))
        <a href="{{ $data['button_url'] }}" style="display: inline-block; padding: 0.65rem 1.25rem; background: var(--cms-color-primary); color: var(--cms-color-primary-contrast); text-decoration: none; border-radius: 0.375rem; font-weight: 600;">
            {{ $data['button_label'] }}
        </a>
    @endif
</section>
