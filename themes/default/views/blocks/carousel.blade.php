@php
    $slides = is_array($data['slides'] ?? null) ? $data['slides'] : [];
    $count = count($slides);
    $loop = (bool) ($data['loop'] ?? true);
    $autoplay = (bool) ($data['autoplay'] ?? false);
    $showArrows = (bool) ($data['show_arrows'] ?? true);
    $showDots = (bool) ($data['show_dots'] ?? true);
    $renderer = app(\App\PageBuilder\PageRenderer::class);
    $isEditor = (bool) ($editorMode ?? false);
    $parentBlockId = (string) ($blockId ?? 'carousel');
    $safeUrl = static function (mixed $url): ?string {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }
        $clean = trim($url);
        if (preg_match('/^\s*(?:javascript|data|vbscript|file):/i', $clean)) {
            return null;
        }
        return $clean;
    };
@endphp

<div
    class="cms-block cms-block--carousel"
    x-data="{
        idx: 0,
        total: {{ $count }},
        timer: null,
        paused: false,
        next() { this.idx = this.idx + 1 < this.total ? this.idx + 1 : ({{ $loop ? 'true' : 'false' }} ? 0 : this.idx); },
        prev() { this.idx = this.idx > 0 ? this.idx - 1 : ({{ $loop ? 'true' : 'false' }} ? Math.max(0, this.total - 1) : 0); },
        init() {
            if ({{ ($autoplay && ! $isEditor && $count > 1) ? 'true' : 'false' }} && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                this.timer = setInterval(() => { if (!this.paused) this.next(); }, 5000);
            }
        },
        destroy() {
            if (this.timer) { clearInterval(this.timer); this.timer = null; }
        }
    }"
    @mouseenter="paused = true"
    @mouseleave="paused = false"
    @focusin="paused = true"
    @focusout="paused = false"
    style="position: relative; margin: 1.5rem 0;"
>
    @foreach ($slides as $sIdx => $slide)
        @php
            $imgUrl = $safeUrl($slide['image_url'] ?? null);
            $ctaUrl = $safeUrl($slide['cta_url'] ?? null);
            $heading = is_string($slide['heading'] ?? null) ? trim($slide['heading']) : '';
            $caption = is_string($slide['caption'] ?? null) ? trim($slide['caption']) : '';
            $ctaLabel = is_string($slide['cta_label'] ?? null) ? trim($slide['cta_label']) : '';
        @endphp
        <div x-show="idx === {{ $sIdx }}" @if ($isEditor) data-cms-column-slot="{{ $parentBlockId }}:{{ $sIdx }}" @endif style="border: 1px solid var(--cms-color-border, #e2e8f0); border-radius: var(--cms-radius, 0.5rem); padding: 1.5rem;">
            @if ($imgUrl)
                <img src="{{ $imgUrl }}" alt="{{ $heading !== '' ? $heading : 'Slide '.($sIdx + 1) }}" loading="lazy" style="width: 100%; max-height: 24rem; object-fit: cover; border-radius: 0.375rem; margin-bottom: 1rem;" />
            @endif
            @if ($heading !== '')
                <h3 style="margin: 0 0 0.5rem;">{{ $heading }}</h3>
            @endif
            @if ($caption !== '')
                <p style="margin: 0 0 1rem; color: var(--cms-color-muted, #64748b);">{{ $caption }}</p>
            @endif
            @if ($ctaLabel !== '' && $ctaUrl)
                <a href="{{ $ctaUrl }}" style="display: inline-block; padding: 0.5rem 1rem; background: var(--cms-color-primary, #1d4ed8); color: #fff; border-radius: 0.375rem; text-decoration: none; font-weight: 600;">{{ $ctaLabel }}</a>
            @endif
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
                <button type="button" @click="idx = {{ $sIdx }}" :aria-current="idx === {{ $sIdx }} ? 'true' : 'false'" aria-label="Go to slide {{ $sIdx + 1 }}" style="width: 8px; height: 8px; border-radius: 9999px; border: 0; cursor: pointer; background: var(--cms-color-primary, #1d4ed8);" :style="idx === {{ $sIdx }} ? 'opacity: 1' : 'opacity: 0.3'"></button>
            @endforeach
        </div>
    @endif
</div>
