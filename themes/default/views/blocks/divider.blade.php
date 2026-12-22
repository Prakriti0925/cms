@php
    $lineStyle = in_array($data['style'] ?? 'solid', ['solid', 'dashed', 'dotted'], true)
        ? $data['style']
        : 'solid';
@endphp

<hr class="cms-block cms-block--divider" style="border: 0; border-top: 1px {{ $lineStyle }} var(--cms-color-border, #e2e8f0); margin: 1.5rem 0;" />
