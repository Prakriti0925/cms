@php
    $variant = in_array($data['variant'] ?? 'info', ['info', 'success', 'warning', 'danger'], true) ? $data['variant'] : 'info';
    $title = (string) ($data['title'] ?? '');
    $body = \App\Filament\Pages\VisualPageBuilder::sanitizeRichText((string) ($data['body'] ?? ''));
    $dismissible = (bool) ($data['dismissible'] ?? false);
    $iconSvg = \App\PageBuilder\Blocks\SvgBlock::sanitizeSvg((string) ($data['icon_svg'] ?? ''));
    $children = is_array($data['blocks'] ?? null) ? $data['blocks'] : [];
    $isEditor = (bool) ($editorMode ?? false);
    $parentBlockId = (string) ($blockId ?? 'callout');
    $renderer = app(\App\PageBuilder\PageRenderer::class);

    $palette = match ($variant) {
        'success' => 'background: #ecfdf5; border-color: #10b981; color: #065f46;',
        'warning' => 'background: #fffbeb; border-color: #f59e0b; color: #92400e;',
        'danger' => 'background: #fef2f2; border-color: #ef4444; color: #991b1b;',
        default => 'background: #eff6ff; border-color: #3b82f6; color: #1e40af;',
    };
@endphp

<div
    class="cms-block cms-block--callout cms-callout--{{ $variant }}"
    role="note"
    @if ($dismissible) x-data="{ open: true }" x-show="open" @endif
    style="position: relative; border-left: 4px solid; border-radius: var(--cms-radius, 0.375rem); padding: 1rem 1.25rem; margin: 1rem 0; {{ $palette }}"
>
    @if ($dismissible)
        <button type="button" @click="open = false" aria-label="Dismiss" style="position: absolute; top: 0.5rem; right: 0.75rem; background: transparent; border: 0; color: inherit; cursor: pointer; font-size: 1.125rem;">&times;</button>
    @endif

    <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
        @if ($iconSvg !== '')
            <span style="display: inline-flex; width: 1.25rem; height: 1.25rem; flex-shrink: 0; margin-top: 0.125rem;">{!! $iconSvg !!}</span>
        @endif
        <div style="flex: 1; min-width: 0;">
            @if ($title !== '')
                <div style="font-weight: 700; margin-bottom: 0.25rem;" @if ($isEditor) data-cms-editable="title" data-cms-editable-type="text" @endif>{{ $title }}</div>
            @endif
            @if ($body !== '')
                <div @if ($isEditor) data-cms-editable="body" data-cms-editable-type="richtext" @endif>{!! $body !!}</div>
            @endif
            @if ($children !== [] || $isEditor)
                <div style="margin-top: 0.5rem;" @if ($isEditor) data-cms-column-slot="{{ $parentBlockId }}:0" @endif>
                    @if ($children !== [])
                        {!! $renderer->render(['schema_version' => 1, 'blocks' => $children], $context ?? []) !!}
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
