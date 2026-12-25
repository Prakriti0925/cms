@php
    $tone = (crc32($product->slug) % 5) + 1;
    $latestVersion = $product->versions->first();
    $typeLabel = \Illuminate\Support\Str::headline((string) $product->type);
@endphp
<div class="preview tone-{{ $tone }}" aria-hidden="true">
    <div class="preview-window">
        <div class="preview-chrome">
            <i></i><i></i><i></i>
        </div>
        <div class="preview-page">
            <div class="preview-nav">
                <b>{{ \Illuminate\Support\Str::limit($product->name, 24) }}</b>
                <div class="preview-links">
                    <span></span><span></span><span></span>
                </div>
            </div>
            <div class="preview-hero">
                <small>{{ $typeLabel }}</small>
                <strong>{{ \Illuminate\Support\Str::limit($product->name, 42) }}</strong>
                <div class="preview-action"></div>
            </div>
            <div class="preview-tiles">
                <span></span><span></span><span></span>
            </div>
        </div>
    </div>
    <span class="preview-badge">{{ $latestVersion ? 'v'.$latestVersion->version : 'Preview' }}</span>
</div>
