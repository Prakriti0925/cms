<x-filament-panels::page>
    <div class="space-y-4">
        <p class="text-sm text-gray-600 dark:text-gray-400">
            Cached license entitlements with offline grace-period protection. License keys are stored encrypted and are never logged.
        </p>

        <form wire:submit="activateLicense" class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
            <label for="license-key" class="block text-sm font-semibold">Activate a license</label>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                Enter the key from your Marketplace purchase. Activation is bound to this installation and domain.
            </p>
            <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                <input
                    id="license-key"
                    type="password"
                    wire:model="licenseKey"
                    autocomplete="off"
                    placeholder="License key"
                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30 dark:border-gray-600 dark:bg-gray-900"
                >
                <x-filament::button type="submit" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="activateLicense">Activate</span>
                    <span wire:loading wire:target="activateLicense">Activating…</span>
                </x-filament::button>
            </div>
            @error('licenseKey')
                <p class="mt-2 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
            @enderror
        </form>

        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="p-3">Product</th>
                        <th class="p-3">State</th>
                        <th class="p-3">Ownership</th>
                        <th class="p-3">Update Entitlement</th>
                        <th class="p-3">Activation</th>
                        <th class="p-3">Grace Until</th>
                        <th class="p-3"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->licenses as $license)
                        @php($state = $license->resolveState()->value)
                        <tr class="border-t border-gray-200 dark:border-gray-700">
                            <td class="p-3 font-medium">{{ $license->product_slug }}</td>
                            <td class="p-3">
                                <span @class([
                                    'inline-flex rounded-full px-2 py-0.5 text-xs font-semibold',
                                    'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400' => in_array($state, ['active', 'grace'], true),
                                    'bg-warning-100 text-warning-700 dark:bg-warning-500/20 dark:text-warning-400' => $state === 'expired',
                                    'bg-danger-100 text-danger-700 dark:bg-danger-500/20 dark:text-danger-400' => $state === 'revoked',
                                ])>{{ ucfirst($state) }}</span>
                            </td>
                            <td class="p-3">{{ $license->ownership_status }}</td>
                            <td class="p-3">{{ $license->update_entitlement_status }}</td>
                            <td class="p-3">{{ $license->activation_status }}</td>
                            <td class="p-3">{{ $license->grace_until?->toDateString() ?? '—' }}</td>
                            <td class="p-3 text-right">
                                @if ($license->license_key)
                                    <x-filament::button
                                        size="xs"
                                        color="gray"
                                        wire:click="verifyLicense({{ $license->id }})"
                                        wire:loading.attr="disabled"
                                    >
                                        Verify now
                                    </x-filament::button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-4 text-center text-gray-500">No licenses activated yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
