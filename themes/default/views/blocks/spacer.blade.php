@php
    $height = is_string($data['height'] ?? null) && preg_match('/^[0-9.]+(?:rem|px)$/', $data['height'])
        ? $data['height']
        : '2rem';
@endphp

<div class="cms-block cms-block--spacer" aria-hidden="true" style="height: {{ $height }};"></div>
