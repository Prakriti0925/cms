<x-filament-panels::page>
    <style>
        .mkt-preview {
            position: relative;
            aspect-ratio: 16 / 10;
            overflow: hidden;
            border-bottom: 1px solid rgba(148, 163, 184, .2);
            background: linear-gradient(135deg, var(--mkt-a, #3730a3), var(--mkt-b, #0f172a));
            --mkt-c: #fbbf24;
        }
        .mkt-preview-tone-2 { --mkt-a: #0e7490; --mkt-b: #111827; --mkt-c: #67e8f9; }
        .mkt-preview-tone-3 { --mkt-a: #7c2d12; --mkt-b: #1c1917; --mkt-c: #fdba74; }
        .mkt-preview-tone-4 { --mkt-a: #4c1d95; --mkt-b: #111827; --mkt-c: #c4b5fd; }
        .mkt-preview-tone-5 { --mkt-a: #065f46; --mkt-b: #0f172a; --mkt-c: #6ee7b7; }
        .mkt-preview-window {
            position: absolute;
            inset: 13% 9%;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, .14);
            border-radius: 10px;
            background: rgba(2, 6, 23, .82);
            box-shadow: 0 16px 50px rgba(0, 0, 0, .35);
        }
        .mkt-preview-chrome {
            display: flex;
            align-items: center;
            gap: 4px;
            height: 20px;
            padding: 0 8px;
            border-bottom: 1px solid rgba(148, 163, 184, .12);
            background: rgba(15, 23, 42, .95);
        }
        .mkt-preview-chrome i { width: 4px; height: 4px; border-radius: 99px; background: rgba(148, 163, 184, .55); }
        .mkt-preview-page { padding: 12px 13px; }
        .mkt-preview-nav { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
        .mkt-preview-nav b { color: #e2e8f0; font-size: 7px; }
        .mkt-preview-nav-lines { display: flex; gap: 4px; }
        .mkt-preview-nav-lines i { width: 13px; height: 3px; border-radius: 99px; background: rgba(148, 163, 184, .35); }
        .mkt-preview-hero {
            padding: 12px;
            border-radius: 7px;
            background: linear-gradient(135deg, rgba(255, 255, 255, .11), rgba(255, 255, 255, .02));
        }
        .mkt-preview-hero small {
            display: block;
            margin-bottom: 6px;
            color: var(--mkt-c);
            font-size: 5px;
            font-weight: 800;
            letter-spacing: .12em;
            text-transform: uppercase;
        }
        .mkt-preview-hero strong {
            display: block;
            max-width: 92%;
            color: #fff;
            font-size: 13px;
            line-height: 1.05;
            letter-spacing: -.03em;
        }
        .mkt-preview-button { display: block; width: 44px; height: 12px; margin-top: 9px; border-radius: 4px; background: var(--mkt-c); }
        .mkt-preview-tiles { display: grid; grid-template-columns: repeat(3, 1fr); gap: 5px; margin-top: 7px; }
        .mkt-preview-tiles i { display: block; height: 22px; border: 1px solid rgba(255, 255, 255, .06); border-radius: 4px; background: rgba(255, 255, 255, .09); }
        .mkt-preview-version {
            position: absolute;
            right: 12px;
            bottom: 12px;
            padding: 5px 8px;
            border: 1px solid rgba(255, 255, 255, .14);
            border-radius: 999px;
            background: rgba(2, 6, 23, .65);
            color: #e2e8f0;
            font-size: 9px;
            font-weight: 700;
            backdrop-filter: blur(8px);
        }
    </style>

    <div
        class="space-y-4"
        x-data="{
            previewUrl: null,
            previewTitle: '',
            openPreview(url, title) {
                this.previewUrl = url;
                this.previewTitle = title;
            },
            closePreview() {
                this.previewUrl = null;
                this.previewTitle = '';
            }
        }"
        @keydown.escape.window="closePreview()"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold">Available to buy</h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    Published products from the Marketplace, with their current price and latest version.
                </p>
            </div>
            <x-filament::button wire:click="syncCatalog" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="syncCatalog">Sync Catalog</span>
                <span wire:loading wire:target="syncCatalog">Syncing…</span>
            </x-filament::button>
        </div>

        @if ($syncError)
            <div class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">
                {{ $syncError }}
            </div>
        @endif

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($catalog as $item)
                @php
                    $license = $this->cachedLicenses[$item['slug']] ?? null;
                    $priceCents = (int) ($item['price_cents'] ?? 0);
                    $currency = strtoupper((string) ($item['currency'] ?? 'USD'));
                    $isFree = $priceCents === 0;
                    $productUrl = $item['product_url'] ?? null;
                    $previewUrl = $productUrl
                        ? $productUrl.(str_contains($productUrl, '?') ? '&' : '?').'embed=1'
                        : null;
                @endphp
                <article class="flex flex-col overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
                    @include('filament.pages.partials.marketplace-preview', ['item' => $item])

                    <div class="flex flex-1 flex-col p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="truncate font-semibold">{{ $item['name'] }}</h3>
                                <p class="mt-0.5 text-xs text-gray-500">
                                    {{ $item['category'] ?? 'Uncategorised' }}
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                {{ $item['type'] ?? 'module' }}
                            </span>
                        </div>

                        <p class="mt-3 flex-1 text-sm text-gray-600 dark:text-gray-400">{{ $item['summary'] ?? '' }}</p>

                        <div class="mt-4 flex items-end justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400">Price</p>
                                <p class="text-2xl font-bold text-gray-950 dark:text-white">
                                    @if ($isFree)
                                        Free
                                    @else
                                        {{ $currency }} {{ number_format($priceCents / 100, 2) }}
                                    @endif
                                </p>
                            </div>
                            @if (! empty($item['latest_version']))
                                <p class="pb-1 text-xs text-gray-500">Latest v{{ $item['latest_version'] }}</p>
                            @endif
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-3 border-t border-gray-100 pt-3 text-xs dark:border-gray-800">
                            <span class="text-gray-500">
                                License:
                                <strong class="text-gray-700 dark:text-gray-200">{{ $license?->ownership_status ?? 'Not licensed' }}</strong>
                            </span>
                            @if ($productUrl)
                                <a href="{{ $productUrl }}" target="_blank" rel="noopener" class="font-semibold text-primary-600 underline">
                                    View product
                                </a>
                            @endif
                        </div>

                        @if ($previewUrl)
                            <button
                                type="button"
                                class="mt-4 inline-flex w-full items-center justify-center rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-700 transition hover:border-gray-300 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                                @click="openPreview(@js($previewUrl), @js($item['name']))"
                            >
                                Quick preview
                            </button>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500 md:col-span-2 xl:col-span-3">
                    No products are available to buy right now.
                </div>
            @endforelse
        </div>

        <div
            x-show="previewUrl"
            x-transition.opacity
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4"
            role="dialog"
            aria-modal="true"
            :aria-label="previewTitle"
        >
            <div
                class="flex h-[88vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-950"
                @click.outside="closePreview()"
            >
                <div class="flex items-center justify-between border-b border-gray-200 px-5 py-3 dark:border-gray-800">
                    <div class="min-w-0">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-primary-600">Product preview</p>
                        <h3 class="truncate text-sm font-semibold" x-text="previewTitle"></h3>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg px-3 py-1.5 text-sm font-semibold text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800"
                        @click="closePreview()"
                    >
                        Close
                    </button>
                </div>
                <iframe
                    :src="previewUrl"
                    class="h-full w-full flex-1 bg-white"
                    :title="previewTitle + ' preview'"
                    loading="lazy"
                ></iframe>
            </div>
        </div>
    </div>
</x-filament-panels::page>
