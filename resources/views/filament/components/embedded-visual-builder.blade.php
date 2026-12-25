@php
    $record = $getRecord();
    $controller = app(\App\Http\Controllers\Admin\BuilderApiController::class);
    $bootstrapPayload = ($record && $record->exists)
        ? app()->call([$controller, 'show'], ['page' => $record])->getData(true)
        : app()->call([$controller, 'blank'])->getData(true);
    $bootstrapUrl = ($record && $record->exists)
        ? route('builder.api.show', ['page' => $record->getKey()], false)
        : route('builder.api.blank', [], false);
@endphp

<div class="w-full" data-builder-summary="embedded-visual-builder-{{ $record?->getKey() ?? 'new' }}">
    <script type="application/json" id="cms-vue-builder-bootstrap">{!! json_encode($bootstrapPayload, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @if ($record && $record->exists)
        <div class="mb-3 flex justify-end">
            <a
                href="{{ \App\Filament\Pages\VisualPageBuilder::getUrl(['record' => $record->getKey()]) }}"
                class="text-xs font-semibold text-primary-600 hover:text-primary-500 dark:text-primary-400"
            >
                Open Visual Builder &rarr;
            </a>
        </div>
    @endif
    <div
        wire:ignore
        id="cms-vue-builder-root"
        data-bootstrap-url="{{ $bootstrapUrl }}"
        data-csrf-token="{{ csrf_token() }}"
    ></div>
    @vite(['resources/js/builder/main.ts'])
</div>
