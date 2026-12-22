@php
    $navItems = ! empty($items) ? $items : [
        ['label' => 'Home', 'url' => url('/'), 'open_in_new_tab' => false, 'children' => []],
        ['label' => 'Admin', 'url' => url('/admin'), 'open_in_new_tab' => false, 'children' => []],
    ];
@endphp

<nav class="cms-nav cms-nav--dropdown" aria-label="Primary Navigation" data-cms-dropdown-nav>
    @foreach ($navItems as $index => $item)
        @if (! empty($item['children']))
            @php($menuId = 'cms-submenu-'.$index)
            <div class="cms-dropdown" style="position: relative; display: inline-flex; align-items: center; gap: 0.25rem;">
                @if (! empty($item['url']))
                    <a
                        href="{{ $item['url'] }}"
                        @if (! empty($item['open_in_new_tab'])) target="_blank" rel="noopener noreferrer" @endif
                    >{{ $item['label'] }}</a>
                @else
                    <span>{{ $item['label'] }}</span>
                @endif
                <button
                    type="button"
                    class="cms-dropdown-toggle"
                    aria-expanded="false"
                    aria-controls="{{ $menuId }}"
                    aria-label="Toggle {{ $item['label'] }} submenu"
                    style="background: transparent; border: 1px solid var(--cms-color-border); border-radius: 0.25rem; padding: 0.125rem 0.375rem; cursor: pointer; color: var(--cms-color-muted);"
                >&#9662;</button>
                <div
                    id="{{ $menuId }}"
                    class="cms-dropdown-panel"
                    hidden
                    style="position: absolute; top: 100%; left: 0; margin-top: 0.5rem; min-width: 12rem; background: var(--cms-color-bg); border: 1px solid var(--cms-color-border); border-radius: 0.375rem; padding: 0.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.08); z-index: 50; display: flex; flex-direction: column; gap: 0.375rem;"
                >
                    @foreach ($item['children'] as $child)
                        <a
                            href="{{ $child['url'] }}"
                            @if (! empty($child['open_in_new_tab'])) target="_blank" rel="noopener noreferrer" @endif
                        >{{ $child['label'] }}</a>
                    @endforeach
                </div>
            </div>
        @else
            <a
                href="{{ $item['url'] }}"
                @if (! empty($item['open_in_new_tab'])) target="_blank" rel="noopener noreferrer" @endif
            >{{ $item['label'] }}</a>
        @endif
    @endforeach
</nav>

@once
    @push('scripts')
        <script>
            document.addEventListener('click', function (event) {
                var toggle = event.target.closest('.cms-dropdown-toggle');
                var panels = document.querySelectorAll('.cms-dropdown-panel');
                if (toggle) {
                    var panel = document.getElementById(toggle.getAttribute('aria-controls'));
                    var expanded = toggle.getAttribute('aria-expanded') === 'true';
                    panels.forEach(function (p) { if (p !== panel) p.hidden = true; });
                    document.querySelectorAll('.cms-dropdown-toggle').forEach(function (b) { if (b !== toggle) b.setAttribute('aria-expanded', 'false'); });
                    toggle.setAttribute('aria-expanded', String(!expanded));
                    if (panel) panel.hidden = expanded;
                    return;
                }
                if (!event.target.closest('.cms-dropdown')) {
                    panels.forEach(function (p) { p.hidden = true; });
                    document.querySelectorAll('.cms-dropdown-toggle').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
                }
            });
            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') return;
                document.querySelectorAll('.cms-dropdown-toggle[aria-expanded="true"]').forEach(function (toggle) {
                    var panel = document.getElementById(toggle.getAttribute('aria-controls'));
                    if (panel) panel.hidden = true;
                    toggle.setAttribute('aria-expanded', 'false');
                    toggle.focus();
                });
            });
        </script>
    @endpush
@endonce
