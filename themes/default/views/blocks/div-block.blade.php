@php
    $tag = in_array($data['tag'] ?? 'div', \App\PageBuilder\Blocks\DivBlock::ALLOWED_TAGS, true) ? $data['tag'] : 'div';
    $children = is_array($data['blocks'] ?? null) ? $data['blocks'] : [];
    $isEditor = (bool) ($editorMode ?? false);
    $parentBlockId = (string) ($blockId ?? 'div');
    $renderer = app(\App\PageBuilder\PageRenderer::class);
@endphp

<{{ $tag }} class="cms-block cms-block--div-block" @if ($isEditor) data-cms-column-slot="{{ $parentBlockId }}:0" @endif>
    @if ($children !== [])
        {!! $renderer->render(['schema_version' => 1, 'blocks' => $children], $context ?? []) !!}
    @elseif ($isEditor)
        <div style="padding: 1rem; border: 1px dashed #cbd5e1; text-align: center; font-size: 0.75rem; color: #64748b;">Empty Div Block — drag elements here</div>
    @endif
</{{ $tag }}>
