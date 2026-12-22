@php
    $navItems = ! empty($items) ? $items : [
        ['label' => 'Home', 'url' => url('/'), 'open_in_new_tab' => false, 'children' => []],
        ['label' => 'Admin', 'url' => url('/admin'), 'open_in_new_tab' => false, 'children' => []],
    ];
@endphp

<div class="cms-drawer-wrapper">
    <button
        type="button"
        class="cms-drawer-trigger"
        aria-expanded="false"
        aria-controls="cms-nav-drawer"
        style="background: transparent; border: 1px solid var(--cms-color-border); border-radius: 0.375rem; padding: 0.375rem 0.75rem; cursor: pointer; font-weight: 600; color: var(--cms-color-text);"
    >Menu</button>

    <aside
        id="cms-nav-drawer"
        class="cms-drawer"
        aria-label="Primary Navigation"
        hidden
        style="position: fixed; top: 0; right: 0; bottom: 0; width: 18rem; max-width: 85vw; background: var(--cms-color-bg); border-left: 1px solid var(--cms-color-border); padding: 1.5rem; z-index: 100; box-shadow: -4px 0 16px rgba(0,0,0,0.12);"
    >
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
            <strong>Navigation</strong>
            <button type="button" class="cms-drawer-close" aria-label="Close menu" style="background: transparent; border: 1px solid var(--cms-color-border); border-radius: 0.25rem; padding: 0.25rem 0.5rem; cursor: pointer;">&times;</button>
        </div>
        <nav class="cms-nav cms-nav--drawer" style="flex-direction: column; align-items: flex-start; gap: 0.75rem;">
            @foreach ($navItems as $item)
                <a
                    href="{{ $item['url'] }}"
                    @if (! empty($item['open_in_new_tab'])) target="_blank" rel="noopener noreferrer" @endif
                >{{ $item['label'] }}</a>
                @if (! empty($item['children']))
                    <div style="padding-left: 1rem; display: flex; flex-direction: column; gap: 0.375rem;">
                        @foreach ($item['children'] as $child)
                            <a
                                href="{{ $child['url'] }}"
                                @if (! empty($child['open_in_new_tab'])) target="_blank" rel="noopener noreferrer" @endif
                            >{{ $child['label'] }}</a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>
    </aside>
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('click', function (event) {
                var trigger = event.target.closest('.cms-drawer-trigger');
                var closeBtn = event.target.closest('.cms-drawer-close');
                var drawer = document.getElementById('cms-nav-drawer');
                if (!drawer) return;
                if (trigger) {
                    var open = trigger.getAttribute('aria-expanded') === 'true';
                    trigger.setAttribute('aria-expanded', String(!open));
                    drawer.hidden = open;
                } else if (closeBtn) {
                    drawer.hidden = true;
                    var btn = document.querySelector('.cms-drawer-trigger');
                    if (btn) { btn.setAttribute('aria-expanded', 'false'); btn.focus(); }
                }
            });
            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') return;
                var drawer = document.getElementById('cms-nav-drawer');
                if (drawer && !drawer.hidden) {
                    drawer.hidden = true;
                    var btn = document.querySelector('.cms-drawer-trigger');
                    if (btn) { btn.setAttribute('aria-expanded', 'false'); btn.focus(); }
                }
            });
        </script>
    @endpush
@endonce
