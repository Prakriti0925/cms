<div>
    @if ($embedded)
        @include('filament.pages.partials.visual-page-builder-body')
    @else
        <x-filament-panels::page>
            @if ($record && $record->exists)
                <div
                    id="cms-vue-builder-root"
                    data-bootstrap-url="{{ route('builder.api.show', ['page' => $record->getKey()], false) }}"
                    data-csrf-token="{{ csrf_token() }}"
                ></div>
                @vite(['resources/js/builder/main.ts'])
            @else
                @include('filament.pages.partials.visual-page-builder-body')
            @endif
        </x-filament-panels::page>
    @endif
</div>
