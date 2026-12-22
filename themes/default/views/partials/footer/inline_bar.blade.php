@if (! empty($items))
    <nav class="cms-nav cms-footer-nav--inline" aria-label="Footer Navigation">
        @foreach ($items as $item)
            <a
                href="{{ $item['url'] }}"
                @if (! empty($item['open_in_new_tab'])) target="_blank" rel="noopener noreferrer" @endif
            >{{ $item['label'] }}</a>
        @endforeach
    </nav>
@endif
