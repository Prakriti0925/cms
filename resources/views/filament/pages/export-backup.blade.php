<x-filament-panels::page>
    <div class="space-y-4">
        <p class="text-sm text-gray-600 dark:text-gray-400">
            Generate a JSON snapshot of all pages, revisions, posts, taxonomies, menus, media metadata, and site settings into the private <code>storage/app/exports</code> directory.
        </p>

        <div>
            <x-filament::button wire:click="exportJson">
                Export JSON Snapshot
            </x-filament::button>
        </div>

        @if ($lastExportPath)
            <p class="text-sm font-medium text-success-600">
                Last export: <code>{{ $lastExportPath }}</code>
            </p>
        @endif
    </div>
</x-filament-panels::page>
