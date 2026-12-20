@php
    $blockType = $type ?? 'unknown';
    $blockSchemaVersion = $schemaVersion ?? 1;
    $fallbackReason = $reason ?? 'missing';
@endphp

<section
    class="cms-block cms-block--missing"
    data-block-type="{{ $blockType }}"
    data-schema-version="{{ $blockSchemaVersion }}"
    data-fallback-reason="{{ $fallbackReason }}"
>
    @if (config('app.debug'))
        <p role="alert" style="padding: 0.75rem 1rem; border: 1px solid #b91c1c; background: #fef2f2; color: #7f1d1d; border-radius: 0.375rem;">
            Page builder block fallback (<code>{{ $fallbackReason }}</code>): <code>{{ $blockType }}</code> (schema v{{ $blockSchemaVersion }}).
        </p>
    @endif
</section>
