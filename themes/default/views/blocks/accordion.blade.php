@php
    $items = is_array($data['items'] ?? null) ? $data['items'] : [];
    $isEditor = (bool) ($editorMode ?? false);
    $parentBlockId = (string) ($blockId ?? 'accordion');
    $renderer = app(\App\PageBuilder\PageRenderer::class);
@endphp

<div class="cms-block cms-block--accordion" style="margin: 1rem 0; display: flex; flex-direction: column; gap: 0.5rem;">
    @foreach ($items as $iIdx => $item)
        <details @if (! empty($item['open'])) open @endif style="border: 1px solid var(--cms-color-border, #e2e8f0); border-radius: var(--cms-radius, 0.375rem); padding: 0.75rem 1rem;">
            <summary style="cursor: pointer; font-weight: 600;">{{ $item['title'] ?? 'Item '.($iIdx + 1) }}</summary>
            <div style="margin-top: 0.75rem;" @if ($isEditor) data-cms-column-slot="{{ $parentBlockId }}:{{ $iIdx }}" @endif>
                @if (! empty($item['content']) && is_string($item['content']))
                    <div class="cms-accordion-content">{!! app(\App\PageBuilder\HtmlSanitizer::class)->sanitize($item['content']) !!}</div>
                @elseif (! empty($item['blocks']) && is_array($item['blocks']))
                    {!! $renderer->render(['schema_version' => 1, 'blocks' => $item['blocks']], $context ?? []) !!}
                @endif
            </div>
        </details>
    @endforeach
</div>
