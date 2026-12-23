@php
    $mode = ($popupType ?? 'popup') === 'slide_in' ? 'slide_in' : 'popup';
    $trigger = (string) ($popupTrigger ?? 'delay');
    $delayMs = max(0, (int) ($popupDelayMs ?? 3000));
    $scrollPct = max(5, min(95, (int) ($popupScrollPercent ?? 50)));
    $storageKey = 'cms_popup_seen_'.($popupId ?? 'default');
@endphp

<div
    x-data="{
        open: false,
        init() {
            if (sessionStorage.getItem('{{ $storageKey }}')) return;
            const trigger = '{{ $trigger }}';
            if (trigger === 'exit_intent') {
                document.addEventListener('mouseleave', (e) => {
                    if (e.clientY <= 0 && !this.open) this.show();
                }, { once: true });
            } else if (trigger === 'scroll_percent') {
                const onScroll = () => {
                    const pct = (window.scrollY / Math.max(1, document.body.scrollHeight - window.innerHeight)) * 100;
                    if (pct >= {{ $scrollPct }}) {
                        this.show();
                        window.removeEventListener('scroll', onScroll);
                    }
                };
                window.addEventListener('scroll', onScroll, { passive: true });
            } else {
                setTimeout(() => this.show(), {{ $delayMs }});
            }
        },
        show() {
            this.open = true;
            sessionStorage.setItem('{{ $storageKey }}', '1');
        },
        close() {
            this.open = false;
        }
    }"
    @keydown.escape.window="close()"
    x-show="open"
    x-cloak
    role="dialog"
    aria-modal="true"
    style="{{ $mode === 'slide_in' ? 'position: fixed; right: 1.25rem; bottom: 1.25rem; z-index: 90; max-width: 24rem;' : 'position: fixed; inset: 0; z-index: 90; display: flex; align-items: center; justify-content: center; background: rgba(15,23,42,0.55); padding: 1rem;' }}"
>
    <div style="position: relative; background: var(--cms-color-bg, #fff); color: var(--cms-color-text, #0f172a); border-radius: var(--cms-radius, 0.5rem); padding: 1.5rem; max-width: 32rem; width: 100%; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2);">
        <button type="button" @click="close()" aria-label="Close" style="position: absolute; top: 0.5rem; right: 0.75rem; background: transparent; border: 0; font-size: 1.25rem; cursor: pointer;">&times;</button>
        {!! $popupHtml ?? '' !!}
    </div>
</div>
