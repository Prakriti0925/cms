@php
    $tabs = is_array($data['tabs'] ?? null) ? $data['tabs'] : [];
    $isEditor = (bool) ($editorMode ?? false);
    $parentBlockId = (string) ($blockId ?? 'tabs');
    $renderer = app(\App\PageBuilder\PageRenderer::class);
@endphp

<div class="cms-block cms-block--tabs" x-data="{ activeTab: 0 }" style="margin: 1rem 0;">
    <div role="tablist" style="display: flex; gap: 0.5rem; border-bottom: 1px solid var(--cms-color-border, #e2e8f0); margin-bottom: 1rem;">
        @foreach ($tabs as $tIdx => $tab)
            <button
                type="button"
                role="tab"
                @click="activeTab = {{ $tIdx }}"
                :aria-selected="activeTab === {{ $tIdx }} ? 'true' : 'false'"
                :style="activeTab === {{ $tIdx }} ? 'border-bottom: 2px solid var(--cms-color-primary, #1d4ed8); color: var(--cms-color-primary, #1d4ed8); font-weight: 600;' : 'border-bottom: 2px solid transparent; color: var(--cms-color-muted, #64748b);'"
                style="background: transparent; border-top: 0; border-left: 0; border-right: 0; padding: 0.5rem 0.75rem; cursor: pointer;"
            >
                {{ $tab['title'] ?? 'Tab '.($tIdx + 1) }}
            </button>
        @endforeach
    </div>

    @foreach ($tabs as $tIdx => $tab)
        <div role="tabpanel" x-show="activeTab === {{ $tIdx }}" @if ($isEditor) data-cms-column-slot="{{ $parentBlockId }}:{{ $tIdx }}" @endif>
            @if (! empty($tab['content']) && is_string($tab['content']))
                <div class="cms-tab-content">{!! app(\App\PageBuilder\HtmlSanitizer::class)->sanitize($tab['content']) !!}</div>
            @elseif (! empty($tab['blocks']) && is_array($tab['blocks']))
                {!! $renderer->render(['schema_version' => 1, 'blocks' => $tab['blocks']], $context ?? []) !!}
            @endif
        </div>
    @endforeach
</div>
