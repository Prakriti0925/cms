@php
    $mode = ($data['mode'] ?? 'fixed') === 'evergreen' ? 'evergreen' : 'fixed';
    $targetIso = (string) ($data['target_datetime'] ?? now()->addDays(7)->toIso8601String());
    $evergreenMin = max(1, (int) ($data['evergreen_minutes'] ?? 60));
    $onExpire = (string) ($data['on_expire'] ?? 'show_message');
    $expiredMsg = (string) ($data['expired_message'] ?? 'This offer has ended.');
@endphp

<div
    class="cms-block cms-block--countdown"
    x-data="{
        d: 0, h: 0, m: 0, s: 0, expired: false,
        init() {
            let endMs = Date.parse('{{ $targetIso }}');
            if ('{{ $mode }}' === 'evergreen') {
                const key = 'cms_cd_{{ md5($targetIso.$evergreenMin) }}';
                const stored = localStorage.getItem(key);
                endMs = stored ? Number(stored) : (Date.now() + {{ $evergreenMin }} * 60000);
                if (!stored) localStorage.setItem(key, String(endMs));
            }
            const tick = () => {
                const diff = Math.max(0, endMs - Date.now());
                if (diff === 0) { this.expired = true; return; }
                this.d = Math.floor(diff / 86400000);
                this.h = Math.floor((diff % 86400000) / 3600000);
                this.m = Math.floor((diff % 3600000) / 60000);
                this.s = Math.floor((diff % 60000) / 1000);
            };
            tick();
            setInterval(tick, 1000);
        }
    }"
    style="margin: 1rem 0;"
>
    <div x-show="!expired" style="display: flex; gap: 1rem; justify-content: center; text-align: center;">
        <div><strong style="font-size: 1.75rem;" x-text="d">0</strong><div style="font-size: 0.75rem;">Days</div></div>
        <div><strong style="font-size: 1.75rem;" x-text="h">0</strong><div style="font-size: 0.75rem;">Hours</div></div>
        <div><strong style="font-size: 1.75rem;" x-text="m">0</strong><div style="font-size: 0.75rem;">Minutes</div></div>
        <div><strong style="font-size: 1.75rem;" x-text="s">0</strong><div style="font-size: 0.75rem;">Seconds</div></div>
    </div>
    @if ($onExpire === 'show_message')
        <p x-show="expired" x-cloak style="text-align: center; font-weight: 600;">{{ $expiredMsg }}</p>
    @endif
</div>
