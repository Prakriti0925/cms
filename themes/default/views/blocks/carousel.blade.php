@php
    $slides = is_array($data['slides'] ?? null) ? $data['slides'] : [];
    $count = count($slides);
    $loop = (bool) ($data['loop'] ?? true);
    $showArrows = (bool) ($data['show_arrows'] ?? true);
    $showDots = (bool) ($data['show_dots'] ?? true);
    $renderer = app(\App\PageBuilder\PageRenderer::class);
    $isEditor = (bool) ($editorMode ?? false);
    $parentBlockId = (string) ($blockId ?? 'carousel');
@endphp

<div
    class="cms-block cms-block--carousel"
    x-data="{
        idx: 0,
        total: {{ $count }},
        next() { this.idx = this.idx + 1 < this.total ? this.idx + 1 : ({{ $loop ? 'true' : 'false' }} ? 0 : this.idx); },
        prev() { this.idx = this.idx > 0 ? this.idx - 1 : ({{ $loop ? 'true' : 'false' }} ? Math.max(0, this.total - 1) : 0); }
    }"
    style="position: relative; margin: 1.5rem 0;"
>
    @foreach ($slides as $sIdx => $slide)
        <div x-show="idx === {{ $sIdx }}" @if ($isEditor) data-cms-column-slot="{{ $parentBlockId }}:{{ $sIdx }}" @endif style="border: 1px solid var(--cms-color-border, #e2e8f0); border-radius: var(--cms-radius, 0.5rem); padding: 1.5rem;">
            @if (! empty($slide['blocks']) && is_array($slide['blocks']))
                {!! $renderer->render(['schema_version' => 1, 'blocks' => $slide['blocks']], $context ?? []) !!}
            @endif
        </div>
    @endforeach

    @if ($count > 1 && $showArrows)
        <div style="display: flex; justify-content: space-between; margin-top: 0.75rem;">
            <button type="button" @click="prev()" aria-label="Previous slide" style="padding: 0.35rem 0.75rem; border: 1px solid var(--cms-color-border, #cbd5e1); border-radius: 0.375rem; background: transparent; cursor: pointer;">&larr; Prev</button>
            <button type="button" @click="next()" aria-label="Next slide" style="padding: 0.35rem 0.75rem; border: 1px solid var(--cms-color-border, #cbd5e1); border-radius: 0.375rem; background: transparent; cursor: pointer;">Next &rarr;</button>
        </div>
    @endif

    @if ($count > 1 && $showDots)
        <div style="display: flex; justify-content: center; gap: 0.375rem; margin-top: 0.5rem;">
            @foreach ($slides as $sIdx => $slide)
                <button type="button" @click="idx = {{ $sIdx }}" :aria-current="idx === {{ $sIdx }} ? 'true' : 'false'" style="width: 8px; height: 8px; border-radius: 9999px; border: 0; cursor: pointer; background: var(--cms-color-primary, #1d4ed8);" :style="idx === {{ $sIdx }} ? 'opacity: 1' : 'opacity: 0.3'"></button>
            @endforeach
        </div>
    @endif
</div>
