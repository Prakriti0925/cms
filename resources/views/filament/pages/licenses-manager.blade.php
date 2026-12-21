<x-filament-panels::page>
    <div class="space-y-4">
        <p class="text-sm text-gray-600 dark:text-gray-400">
            Cached license entitlements with offline grace-period protection. Raw license keys are never logged.
        </p>

        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="p-3">Product</th>
                        <th class="p-3">Ownership</th>
                        <th class="p-3">Update Entitlement</th>
                        <th class="p-3">Activation</th>
                        <th class="p-3">Grace Until</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->licenses as $license)
                        <tr class="border-t border-gray-200 dark:border-gray-700">
                            <td class="p-3 font-medium">{{ $license->product_slug }}</td>
                            <td class="p-3">{{ $license->ownership_status }}</td>
                            <td class="p-3">{{ $license->update_entitlement_status }}</td>
                            <td class="p-3">{{ $license->activation_status }}</td>
                            <td class="p-3">{{ $license->grace_until?->toDateString() ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-4 text-center text-gray-500">No licenses activated yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
