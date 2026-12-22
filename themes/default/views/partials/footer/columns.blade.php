@if (! empty($items))
    <div class="cms-footer-columns" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); gap: 1.5rem; width: 100%; margin-top: 1rem;">
        @foreach ($items as $column)
            <div>
                <h3 style="font-size: 0.875rem; font-weight: 700; margin-bottom: 0.5rem; color: var(--cms-color-text);">
                    @if (! empty($column['url']))
                        <a href="{{ $column['url'] }}" style="color: inherit; text-decoration: none;">{{ $column['label'] }}</a>
                    @else
                        {{ $column['label'] }}
                    @endif
                </h3>
                @if (! empty($column['children']))
                    <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 0.375rem;">
                        @foreach ($column['children'] as $child)
                            <li>
                                <a
                                    href="{{ $child['url'] }}"
                                    style="color: var(--cms-color-muted); text-decoration: none;"
                                    @if (! empty($child['open_in_new_tab'])) target="_blank" rel="noopener noreferrer" @endif
                                >{{ $child['label'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endforeach
    </div>
@endif
