<x-filament-panels::page>
    <div class="space-y-4">
        <p class="text-sm text-gray-600 dark:text-gray-400">
            Installed extensions are treated as trusted PHP code. Ed25519/SHA-256 verification proves origin and integrity, not runtime safety.
        </p>

        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="p-3">Extension</th>
                        <th class="p-3">Type</th>
                        <th class="p-3">Version</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->extensions as $ext)
                        <tr class="border-t border-gray-200 dark:border-gray-700">
                            <td class="p-3 font-medium">{{ $ext->name }} <span class="text-xs text-gray-500">({{ $ext->slug }})</span></td>
                            <td class="p-3">{{ $ext->type }}</td>
                            <td class="p-3">{{ $ext->version }}</td>
                            <td class="p-3">{{ $ext->status }}</td>
                            <td class="p-3">
                                @if ($ext->status === 'active')
                                    <x-filament::button size="xs" color="warning" wire:click="deactivate({{ $ext->id }})">
                                        Deactivate
                                    </x-filament::button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-4 text-center text-gray-500">No extensions installed yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
