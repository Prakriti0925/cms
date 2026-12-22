@php
    $ordered = ! empty($data['ordered']);
    $items = is_array($data['items'] ?? null) ? $data['items'] : [];
@endphp

<div class="cms-block cms-block--list" style="margin: 1rem 0;">
    @if ($ordered)
        <ol style="padding-left: 1.5rem; margin: 0;">
            @foreach ($items as $item)
                @if (is_string($item) && trim($item) !== '')
                    <li>{{ $item }}</li>
                @endif
            @endforeach
        </ol>
    @else
        <ul style="padding-left: 1.5rem; margin: 0;">
            @foreach ($items as $item)
                @if (is_string($item) && trim($item) !== '')
                    <li>{{ $item }}</li>
                @endif
            @endforeach
        </ul>
    @endif
</div>
