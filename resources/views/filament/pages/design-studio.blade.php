<x-filament-panels::page>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900">
            <div class="flex items-center gap-2">
                <x-filament::button size="xs" wire:click="refreshToken">
                    Refresh Preview Token
                </x-filament::button>
                <span class="text-xs text-gray-500">Isolated Separate-Origin Preview Studio</span>
            </div>
        </div>

        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
            @if (! empty($previewUrl))
                <iframe
                    src="{{ $previewUrl }}"
                    class="h-[70vh] w-full border-0"
                    sandbox="allow-same-origin"
                    title="Isolated Preview Studio"
                ></iframe>
            @else
                <div class="p-8 text-center text-sm text-gray-500">
                    Click "Refresh Preview Token" to load an isolated preview session.
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
