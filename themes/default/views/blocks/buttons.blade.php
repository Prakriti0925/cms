@php
    $buttons = is_array($data['buttons'] ?? null) ? array_slice($data['buttons'], 0, 3) : [];
    $sanitizer = app(\App\PageBuilder\HtmlSanitizer::class);
@endphp

<div class="cms-block cms-block--buttons" style="display: flex; flex-wrap: wrap; gap: 0.75rem; margin: 1.25rem 0;">
    @foreach ($buttons as $btn)
        @if (is_array($btn) && ! empty($btn['label']))
            @php
                $safeUrl = $sanitizer->sanitizeUrl($btn['url'] ?? '/') ?? '#';
                $isOutline = ($btn['variant'] ?? 'primary') === 'outline';
            @endphp
            <a
                href="{{ $safeUrl }}"
                style="display: inline-block; padding: 0.6rem 1.25rem; border-radius: var(--cms-radius, 0.375rem); font-weight: 600; text-decoration: none; {{ $isOutline ? 'border: 1px solid var(--cms-color-primary, #1d4ed8); color: var(--cms-color-primary, #1d4ed8); background: transparent;' : 'background: var(--cms-color-primary, #1d4ed8); color: var(--cms-color-primary-contrast, #ffffff);' }}"
            >{{ $btn['label'] }}</a>
        @endif
    @endforeach
</div>
