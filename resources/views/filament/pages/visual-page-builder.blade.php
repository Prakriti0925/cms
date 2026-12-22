<div>
    @if ($embedded)
        @include('filament.pages.partials.visual-page-builder-body')
    @else
        <x-filament-panels::page>
            @include('filament.pages.partials.visual-page-builder-body')
        </x-filament-panels::page>
    @endif
</div>
