@php
    $layout = $data['layout'] ?? '50_50';
    $gridTemplate = match ($layout) {
        '33_33_33' => 'repeat(3, minmax(0, 1fr))',
        '66_33' => '2fr 1fr',
        default => 'repeat(2, minmax(0, 1fr))',
    };
    $columns = is_array($data['columns'] ?? null) ? $data['columns'] : [];
    $renderer = app(\App\PageBuilder\PageRenderer::class);
    $isEditor = (bool) ($editorMode ?? false);
    $parentBlockId = (string) ($blockId ?? 'columns');
@endphp

<section class="cms-block cms-block--columns" style="display: grid; grid-template-columns: {{ $gridTemplate }}; gap: 1.5rem; margin: 1.5rem 0;">
    @foreach ($columns as $colIdx => $col)
        <div class="cms-column" @if ($isEditor) data-cms-column-slot="{{ $parentBlockId }}:{{ $colIdx }}" @endif>
            @if (! empty($col['blocks']) && is_array($col['blocks']))
                {!! $renderer->render(['schema_version' => 1, 'blocks' => $col['blocks']], $context ?? []) !!}
            @endif
        </div>
    @endforeach
</section>
