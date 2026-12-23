@php
    $mode = ($data['mode'] ?? 'counter') === 'progress' ? 'progress' : 'counter';
    $label = (string) ($data['label'] ?? '');
    $prefix = (string) ($data['prefix'] ?? '');
    $target = (int) ($data['target'] ?? 100);
    $suffix = (string) ($data['suffix'] ?? '');
    $pct = max(0, min(100, (int) ($data['percentage'] ?? 85)));
@endphp

<div class="cms-block cms-block--stat-counter" style="margin: 1rem 0;">
    @if ($mode === 'progress')
        <div style="display: flex; justify-content: space-between; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.35rem;">
            <span>{{ $label }}</span>
            <span>{{ $pct }}%</span>
        </div>
        <div style="width: 100%; height: 10px; background: var(--cms-color-border, #e2e8f0); border-radius: 9999px; overflow: hidden;">
            <div style="width: {{ $pct }}%; height: 100%; background: var(--cms-color-primary, #1d4ed8);"></div>
        </div>
    @else
        <div style="text-align: center;">
            <div style="font-size: 2.25rem; font-weight: 800; color: var(--cms-color-primary, #1d4ed8);">{{ $prefix }}{{ $target }}{{ $suffix }}</div>
            @if ($label !== '')
                <div style="font-size: 0.875rem; color: var(--cms-color-muted, #64748b);">{{ $label }}</div>
            @endif
        </div>
    @endif
</div>
