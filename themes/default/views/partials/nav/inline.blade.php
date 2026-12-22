@php
    $navItems = ! empty($items) ? $items : [
        ['label' => 'Home', 'url' => url('/'), 'open_in_new_tab' => false, 'children' => []],
        ['label' => 'Admin', 'url' => url('/admin'), 'open_in_new_tab' => false, 'children' => []],
    ];
@endphp

<nav class="cms-nav cms-nav--inline" aria-label="Primary Navigation">
    @foreach ($navItems as $item)
        <a
            href="{{ $item['url'] }}"
            @if (! empty($item['open_in_new_tab'])) target="_blank" rel="noopener noreferrer" @endif
        >{{ $item['label'] }}</a>
    @endforeach
</nav>
