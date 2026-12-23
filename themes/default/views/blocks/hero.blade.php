@php
    $isEditor = (bool) ($editorMode ?? false);
@endphp
<section class="cms-block cms-block--hero" style="padding: 3rem 0;">
    @if (! empty($data['eyebrow']))
        <p style="text-transform: uppercase; letter-spacing: 0.08em; font-size: 0.75rem; font-weight: 700; color: var(--cms-color-primary); margin-bottom: 0.5rem;" @if ($isEditor) data-cms-editable="eyebrow" data-cms-editable-type="text" @endif>
            {{ $data['eyebrow'] }}
        </p>
    @endif
    <h1 style="font-size: 2.25rem; margin-bottom: 1rem;" @if ($isEditor) data-cms-editable="heading" data-cms-editable-type="text" @endif>{{ $data['heading'] ?? '' }}</h1>
    @if (! empty($data['subheading']))
        <p style="font-size: 1.125rem; color: var(--cms-color-muted); max-width: 46rem; margin-bottom: 1.5rem;" @if ($isEditor) data-cms-editable="subheading" data-cms-editable-type="text" @endif>
            {{ $data['subheading'] }}
        </p>
    @endif
    @if (! empty($data['cta_label']) && ! empty($data['cta_url']))
        <a href="{{ $data['cta_url'] }}" style="display: inline-block; padding: 0.65rem 1.25rem; background: var(--cms-color-primary); color: var(--cms-color-primary-contrast); text-decoration: none; border-radius: 0.375rem; font-weight: 600;" @if ($isEditor) data-cms-editable="cta_label" data-cms-editable-type="text" @endif>
            {{ $data['cta_label'] }}
        </a>
    @endif
</section>
