<x-filament-panels::page>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center gap-4">
            <label class="text-sm font-medium">
                Content Mode:
                <select wire:model.live="mode" wire:change="refreshPreview" class="ml-2 rounded border-gray-300 dark:bg-gray-800">
                    <option value="demo">Sample Demo Content</option>
                    <option value="live">Live Site Content</option>
                </select>
            </label>

            <label class="text-sm font-medium">
                Viewport:
                <select wire:model.live="viewport" wire:change="refreshPreview" class="ml-2 rounded border-gray-300 dark:bg-gray-800">
                    <option value="desktop">Desktop (1440px)</option>
                    <option value="tablet">Tablet (768px)</option>
                    <option value="mobile">Mobile (390px)</option>
                </select>
            </label>

            <label class="text-sm font-medium">
                Ephemeral Primary Color:
                <input type="color" wire:model.live="primaryColor" wire:change="refreshPreview" class="ml-2 h-8 w-12 rounded border" />
            </label>

            <x-filament::button wire:click="refreshPreview">
                Refresh Preview Token
            </x-filament::button>
        </div>

        @if ($previewUrl)
            <div class="overflow-x-auto rounded-lg border border-gray-200 bg-gray-100 p-4 dark:border-gray-700 dark:bg-gray-900">
                <iframe
                    src="{{ $previewUrl }}"
                    title="Isolated Preview Studio"
                    sandbox="allow-same-origin"
                    style="width: {{ $this->viewportWidth() }}; height: 700px; background: #fff; border: 1px solid #cbd5e1; margin: 0 auto; display: block;"
                ></iframe>
            </div>
        @endif
    </div>
</x-filament-panels::page>
