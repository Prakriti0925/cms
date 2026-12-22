@php
    $record = $getRecord();
    $blocks = $get('document.blocks');
    $schemaVersion = (int) ($get('document.schema_version') ?? \App\PageBuilder\DocumentSchema::CURRENT_VERSION);
    $blockCount = is_array($blocks) ? count($blocks) : 0;
@endphp

<div class="w-full space-y-3" data-builder-summary="embedded-visual-builder-{{ $record?->getKey() ?? 'new' }}">
    @if ($record && $record->exists)
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-gray-50/70 px-3 py-2 dark:border-gray-700 dark:bg-gray-900/50">
            <span class="text-xs font-medium text-gray-600 dark:text-gray-300">
                Visual Page Canvas ({{ $blockCount }} {{ \Illuminate\Support\Str::plural('block', $blockCount) }})
            </span>
            <a
                href="{{ \App\Filament\Pages\VisualPageBuilder::getUrl(['record' => $record->getKey()]) }}"
                class="inline-flex items-center gap-1 rounded-md bg-primary-600 px-2.5 py-1 text-xs font-semibold text-white shadow-sm hover:bg-primary-500"
            >
                Open Visual Builder &rarr;
            </a>
        </div>
    @endif

    @livewire(\App\Filament\Pages\VisualPageBuilder::class, [
        'record' => $record,
        'blocks' => is_array($blocks) ? $blocks : [],
        'schemaVersion' => $schemaVersion,
        'embedded' => true,
    ], key('embedded-visual-builder-'.($record?->getKey() ?? 'new')))
</div>
