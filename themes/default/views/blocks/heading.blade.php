@php
    $tag = in_array($data['level'] ?? 'h2', ['h1', 'h2', 'h3'], true) ? $data['level'] : 'h2';
@endphp

<div class="cms-block cms-block--heading" style="margin: 1rem 0;">
    <{{ $tag }} style="margin: 0;">{{ $data['heading'] ?? '' }}</{{ $tag }}>
</div>
