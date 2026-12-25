@php
    $tone = (crc32((string) ($item['slug'] ?? $item['name'])) % 5) + 1;
    $typeLabel = \Illuminate\Support\Str::headline((string) ($item['type'] ?? 'product'));
    $latest = $item['latest_version'] ?? null;
@endphp
<div class="mkt-preview mkt-preview-tone-{{ $tone }}" aria-hidden="true">
    <div class="mkt-preview-window">
        <div class="mkt-preview-chrome">
            <i></i><i></i><i></i>
        </div>
        <div class="mkt-preview-page">
            <div class="mkt-preview-nav">
                <b>{{ \Illuminate\Support\Str::limit((string) $item['name'], 24) }}</b>
                <span class="mkt-preview-nav-lines"><i></i><i></i><i></i></span>
            </div>
            <div class="mkt-preview-hero">
                <small>{{ $typeLabel }}</small>
                <strong>{{ \Illuminate\Support\Str::limit((string) $item['name'], 42) }}</strong>
                <span class="mkt-preview-button"></span>
            </div>
            <div class="mkt-preview-tiles">
                <i></i><i></i><i></i>
            </div>
        </div>
    </div>
    @if ($latest)
        <span class="mkt-preview-version">v{{ $latest }}</span>
    @endif
</div>
