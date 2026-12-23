@php
    $sanitized = \App\PageBuilder\Blocks\SvgBlock::sanitizeSvg((string) ($data['svg_markup'] ?? ''));
    $width = preg_match('/^[0-9.]+(?:px|rem|em|%)$/i', (string) ($data['width'] ?? '48px')) ? (string) $data['width'] : '48px';
    $ariaLabel = (string) ($data['aria_label'] ?? '');
@endphp

<div class="cms-block cms-block--svg" style="display: inline-block; width: {{ $width }};" @if ($ariaLabel !== '') role="img" aria-label="{{ $ariaLabel }}" @endif>
    {!! $sanitized !!}
</div>
