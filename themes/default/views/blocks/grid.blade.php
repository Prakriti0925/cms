@php
    $cols = (string) ($data['columns'] ?? 'repeat(3, minmax(0, 1fr))');
    if (! preg_match('/^(?:repeat\(\d{1,2},\s*minmax\(0,\s*1fr\)\)|[0-9.]+fr(?:\s+[0-9.]+fr){0,5}|1fr)$/i', $cols)) {
        $cols = 'repeat(3, minmax(0, 1fr))';
    }
    $gap = preg_match('/^[0-9.]+(?:rem|px|em|%)$/i', (string) ($data['gap'] ?? '1.5rem')) ? (string) $data['gap'] : '1.5rem';
    $children = is_array($data['blocks'] ?? null) ? $data['blocks'] : [];
    $isEditor = (bool) ($editorMode ?? false);
    $parentBlockId = (string) ($blockId ?? 'grid');
    $renderer = app(\App\PageBuilder\PageRenderer::class);
@endphp

<div class="cms-block cms-block--grid" style="display: grid; grid-template-columns: {{ $cols }}; gap: {{ $gap }};" @if ($isEditor) data-cms-column-slot="{{ $parentBlockId }}:0" @endif>
    @if ($children !== [])
        {!! $renderer->render(['schema_version' => 1, 'blocks' => $children], $context ?? []) !!}
    @elseif ($isEditor)
        <div style="grid-column: 1 / -1; padding: 1rem; border: 1px dashed #cbd5e1; text-align: center; font-size: 0.75rem; color: #64748b;">Empty Grid Container — drag elements here</div>
    @endif
</div>
