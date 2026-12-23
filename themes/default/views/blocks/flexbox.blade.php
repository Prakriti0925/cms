@php
    $dir = in_array($data['direction'] ?? 'row', ['row', 'column', 'row-reverse', 'column-reverse'], true) ? $data['direction'] : 'row';
    $wrap = in_array($data['wrap'] ?? 'wrap', ['wrap', 'nowrap', 'wrap-reverse'], true) ? $data['wrap'] : 'wrap';
    $justify = in_array($data['justify'] ?? 'flex-start', ['flex-start', 'center', 'flex-end', 'space-between', 'space-around', 'space-evenly'], true) ? $data['justify'] : 'flex-start';
    $align = in_array($data['align'] ?? 'stretch', ['stretch', 'flex-start', 'center', 'flex-end', 'baseline'], true) ? $data['align'] : 'stretch';
    $gap = preg_match('/^[0-9.]+(?:rem|px|em|%)$/i', (string) ($data['gap'] ?? '1rem')) ? (string) $data['gap'] : '1rem';
    $children = is_array($data['blocks'] ?? null) ? $data['blocks'] : [];
    $isEditor = (bool) ($editorMode ?? false);
    $parentBlockId = (string) ($blockId ?? 'flexbox');
    $renderer = app(\App\PageBuilder\PageRenderer::class);
@endphp

<div class="cms-block cms-block--flexbox" style="display: flex; flex-direction: {{ $dir }}; flex-wrap: {{ $wrap }}; justify-content: {{ $justify }}; align-items: {{ $align }}; gap: {{ $gap }};" @if ($isEditor) data-cms-column-slot="{{ $parentBlockId }}:0" @endif>
    @if ($children !== [])
        {!! $renderer->render(['schema_version' => 1, 'blocks' => $children], $context ?? []) !!}
    @elseif ($isEditor)
        <div style="padding: 1rem; width: 100%; border: 1px dashed #cbd5e1; text-align: center; font-size: 0.75rem; color: #64748b;">Empty Flexbox Container — drag elements here</div>
    @endif
</div>
