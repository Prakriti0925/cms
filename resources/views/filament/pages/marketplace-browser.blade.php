<x-filament-panels::page>
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Browse verified extensions from the Marketplace API. Payment keys and signing private keys remain strictly outside this CMS.
            </p>
            <x-filament::button wire:click="syncCatalog">
                Sync Catalog
            </x-filament::button>
        </div>

        @if ($syncError)
            <div class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">
                {{ $syncError }}
            </div>
        @endif

        <div class="grid gap-4 md:grid-cols-2">
            @forelse ($catalog as $item)
                @php($license = $this->cachedLicenses[$item['slug']] ?? null)
                <div class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold">{{ $item['name'] }}</h3>
                        <span class="text-xs uppercase text-gray-500">{{ $item['type'] ?? 'module' }}</span>
                    </div>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $item['summary'] ?? '' }}</p>
                    <div class="mt-3 flex items-center justify-between text-xs">
                        <span>License: <strong>{{ $license?->ownership_status ?? 'Not licensed' }}</strong></span>
                        <a href="{{ url('/admin/design-studio') }}" class="text-primary-600 underline">Open in Design Studio</a>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">No catalog items loaded.</p>
            @endforelse
        </div>
    </div>
</x-filament-panels::page>
