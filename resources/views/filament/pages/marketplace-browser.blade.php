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
        .mkt-toolbar { border-bottom: 1px solid #e5e7eb; }
        .dark .mkt-toolbar { border-bottom-color: rgba(255, 255, 255, 0.1); }
        .mkt-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
        }
        .mkt-card:hover { border-color: #d1d5db; }
        .dark .mkt-card {
            background: #111827;
            border-color: rgba(255, 255, 255, 0.1);
        }
        .dark .mkt-card:hover { border-color: rgba(255, 255, 255, 0.22); }
        .mkt-icon {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            color: #374151;
        }
        .dark .mkt-icon {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.1);
            color: #e5e7eb;
        }
        .mkt-footer { border-top: 1px solid #f3f4f6; }
        .dark .mkt-footer { border-top-color: rgba(255, 255, 255, 0.08); }
        .mkt-search {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            color: #111827;
        }
        .dark .mkt-search {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.12);
            color: #f9fafb;
        }
        .mkt-tab { color: #4b5563; }
        .mkt-tab:hover { background: #f3f4f6; color: #111827; }
        .dark .mkt-tab { color: #9ca3af; }
        .dark .mkt-tab:hover { background: rgba(255, 255, 255, 0.06); color: #f9fafb; }
        .mkt-tab-active { background: #111827; color: #ffffff; }
        .dark .mkt-tab-active { background: #f9fafb; color: #111827; }
    </style>

    <div
        class="space-y-5"
        x-data="{
            previewUrl: null,
            previewTitle: '',
            search: '',
            activeType: 'all',
            openPreview(url, title) {
                this.previewUrl = url;
                this.previewTitle = title;
            },
            closePreview() {
                this.previewUrl = null;
                this.previewTitle = '';
            },
            matches(name, summary, type) {
                const typeOk = this.activeType === 'all' || type === this.activeType;
                if (! typeOk) return false;
                const q = this.search.trim().toLowerCase();
                if (! q) return true;
                return name.toLowerCase().includes(q) || summary.toLowerCase().includes(q);
            }
        }"
        @keydown.escape.window="closePreview()"
    >
        <div class="mkt-toolbar flex flex-wrap items-center justify-between gap-3 pb-4">
            @if ($productSlug)
                <div>
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">Product details</h2>
                    <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                        Review the selected product and complete your purchase.
                    </p>
                </div>
            @else
                <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Filter by product type">
                    @foreach ([['all', 'All'], ['theme', 'Themes'], ['block_pack', 'Block Packs'], ['module', 'Modules']] as [$typeKey, $typeLabel])
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="activeType === '{{ $typeKey }}'"
                            @click="activeType = '{{ $typeKey }}'"
                            :class="activeType === '{{ $typeKey }}' ? 'mkt-tab-active' : 'mkt-tab'"
                            class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                        >
                            {{ $typeLabel }}
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="flex flex-wrap items-center gap-2">
                <span
                    data-catalog-source="{{ $catalogSource }}"
                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                    style="{{ $catalogSource === 'live' ? 'background:#ecfdf5;color:#047857;' : ($catalogSource === 'cached' ? 'background:#eff6ff;color:#1d4ed8;' : 'background:#fef3c7;color:#92400e;') }}"
                >
                    <span class="h-1.5 w-1.5 rounded-full" style="{{ $catalogSource === 'live' ? 'background:#10b981;' : ($catalogSource === 'cached' ? 'background:#3b82f6;' : 'background:#f59e0b;') }}"></span>
                    {{ $catalogSource === 'live' ? 'Live' : ($catalogSource === 'cached' ? 'Cached' : 'Offline') }}
                </span>
                @if (! $productSlug)
                    <input
                        type="search"
                        x-model="search"
                        wire:model.live.debounce.250ms="search"
                        placeholder="Search extensions…"
                        aria-label="Search extensions"
                        class="mkt-search w-44 rounded-lg px-3 py-1.5 text-xs focus:outline-none sm:w-52"
                    />
                    <select wire:model.live="pricingFilter" aria-label="Filter by pricing" class="mkt-search rounded-lg px-2 py-1.5 text-xs">
                        <option value="all">All pricing</option>
                        <option value="free">Free</option>
                        <option value="premium">Premium</option>
                    </select>
                    @if (count($this->categories) > 1)
                        <select wire:model.live="selectedCategory" aria-label="Filter by category" class="mkt-search rounded-lg px-2 py-1.5 text-xs">
                            <option value="all">All categories</option>
                            @foreach ($this->categories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    @endif
                    <select wire:model.live="sortBy" aria-label="Sort products" class="mkt-search rounded-lg px-2 py-1.5 text-xs">
                        <option value="featured">Featured</option>
                        <option value="newest">Newest</option>
                        <option value="name">Name (A–Z)</option>
                        <option value="price_asc">Price: Low to High</option>
                        <option value="price_desc">Price: High to Low</option>
                    </select>
                    @if ($search !== '' || $selectedCategory !== 'all' || $pricingFilter !== 'all' || $sortBy !== 'featured')
                        <button type="button" wire:click="clearFilters" @click="search = ''; activeType = 'all'" class="rounded-lg px-2 py-1.5 text-xs font-medium text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">
                            Clear
                        </button>
                    @endif
                @endif
                <x-filament::button color="gray" size="sm" wire:click="refreshCatalog" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="refreshCatalog">Refresh</span>
                    <span wire:loading wire:target="refreshCatalog">Syncing…</span>
                </x-filament::button>
            </div>
        </div>

        @if ($syncError)
            <div class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">
                {{ $syncError }}
            </div>
        @endif

        @if ($installStatus)
            <div class="rounded-lg border border-blue-300 bg-blue-50 p-3 text-sm text-blue-900">
                {{ $installStatus }}
            </div>
        @endif

        @if ($installError)
            <div class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-900">
                {{ $installError }}
            </div>
        @endif

        @if ($purchasedSlug)
            @php
                $purchasedLicense = $this->cachedLicenses[$purchasedSlug] ?? null;
                $purchasedEntitled = $purchasedLicense !== null && $purchasedLicense->ownership_status === 'owned';
            @endphp
            @if (! $purchasedEntitled)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-900">
                    <span>
                        Waiting for license confirmation for <strong>{{ $purchasedSlug }}</strong>. Once the payment webhook completes, click Refresh Status.
                    </span>
                    <x-filament::button size="xs" wire:click="syncCatalog">
                        Refresh Status
                    </x-filament::button>
                </div>
            @endif
        @endif

        @if ($productSlug)
            @php
                $product = $this->focusedProduct;
                $productLicense = $product ? ($this->cachedLicenses[$product['slug']] ?? null) : null;
                $productState = $product ? $this->productState($product) : null;
                $productCheckoutUrl = $product ? $this->purchaseUrl($product) : null;
                $productPriceCents = (int) ($product['price_cents'] ?? 0);
                $productCurrency = strtoupper((string) ($product['currency'] ?? 'USD'));
                $productIsFree = $productPriceCents === 0;
                $productUrl = $product['product_url'] ?? null;
                $productPreviewUrl = $productUrl
                    ? $productUrl.(str_contains($productUrl, '?') ? '&' : '?').'embed=1'
                    : null;
            @endphp

            <a href="{{ \App\Filament\Pages\MarketplaceBrowser::getUrl() }}" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-600">
                &larr; All Marketplace products
            </a>

            @if ($product)
                <div class="grid gap-4 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)]">
                    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
                        @include('filament.pages.partials.marketplace-preview', ['item' => $product])
                    </div>

                    <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="text-lg font-semibold">{{ $product['name'] }}</h3>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    <p class="text-xs text-gray-500">{{ $product['category'] ?? 'Uncategorised' }}</p>
                                    @include('filament.pages.partials.marketplace-state-badge', ['state' => $productState])
                                </div>
                            </div>
                            <span class="shrink-0 rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                {{ $product['type'] ?? 'module' }}
                            </span>
                        </div>

                        <p class="mt-4 text-sm leading-6 text-gray-600 dark:text-gray-400">{{ $product['summary'] ?? '' }}</p>

                        <div class="mt-6 flex items-end justify-between gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400">Price</p>
                                <p class="text-3xl font-bold text-gray-950 dark:text-white">
                                    @if ($productIsFree)
                                        Free
                                    @else
                                        {{ $productCurrency }} {{ number_format($productPriceCents / 100, 2) }}
                                    @endif
                                </p>
                            </div>
                            @if (! empty($product['latest_version']))
                                <p class="pb-1 text-xs text-gray-500">Latest v{{ $product['latest_version'] }}</p>
                            @endif
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-3 border-t border-gray-100 pt-3 text-xs dark:border-gray-800">
                            <span class="text-gray-500">
                                License:
                                <strong class="text-gray-700 dark:text-gray-200">{{ $productLicense->ownership_status ?? 'Not licensed' }}</strong>
                                @if (! empty($productState['installed_version']))
                                    · Installed v{{ $productState['installed_version'] }}
                                @endif
                            </span>
                            @if ($productUrl)
                                <a href="{{ $productUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-primary-600 underline">View product</a>
                            @endif
                        </div>

                        <div class="mt-5 flex flex-col gap-2">
                            @include('filament.pages.partials.marketplace-state-actions', [
                                'state' => $productState,
                                'slug' => $product['slug'],
                                'checkoutUrl' => $productCheckoutUrl,
                                'installingSlug' => $installingSlug,
                            ])
                        </div>

                        @if ($productPreviewUrl)
                            <button
                                type="button"
                                class="mt-2 inline-flex w-full items-center justify-center rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-700 transition hover:border-gray-300 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                                @click="openPreview(@js($productPreviewUrl), @js($product['name']))"
                            >
                                Quick preview
                            </button>
                        @endif
                    </div>
                </div>
            @else
                <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500">
                    The selected product could not be loaded. It may no longer be available.
                </div>
            @endif
        @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($catalog as $item)
                @php
                    $license = $this->cachedLicenses[$item['slug']] ?? null;
                    $itemState = $this->productState($item);
                    $priceCents = (int) ($item['price_cents'] ?? 0);
                    $currency = strtoupper((string) ($item['currency'] ?? 'USD'));
                    $isFree = $priceCents === 0;
                    $formattedPrice = $isFree
                        ? 'Free'
                        : ($currency === 'USD'
                            ? '$'.(floor($priceCents / 100) == $priceCents / 100 ? number_format($priceCents / 100, 0) : number_format($priceCents / 100, 2))
                            : $currency.' '.number_format($priceCents / 100, 2));
                    $rawType = (string) ($item['type'] ?? 'module');
                    $typeLabel = match ($rawType) {
                        'theme' => 'Theme',
                        'block_pack' => 'Block Pack',
                        default => ucfirst(str_replace('_', ' ', $rawType)),
                    };
                    $productUrl = $item['product_url'] ?? null;
                    $checkoutUrl = $this->purchaseUrl($item);
                    $previewUrl = $productUrl
                        ? $productUrl.(str_contains($productUrl, '?') ? '&' : '?').'embed=1'
                        : null;
                @endphp
                <article
                    id="product-{{ \Illuminate\Support\Str::slug((string) ($item['slug'] ?? '')) }}"
                    x-show="matches(@js((string) ($item['name'] ?? '')), @js((string) ($item['summary'] ?? '')), @js($rawType))"
                    class="mkt-card flex flex-col rounded-xl p-5 transition"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="mkt-icon flex h-10 w-10 shrink-0 items-center justify-center rounded-lg">
                                @if ($rawType === 'theme')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 20V9"/></svg>
                                @elseif ($rawType === 'block_pack')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                                @else
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 2L3 7l9 5 9-5-9-5z"/><path d="M3 12l9 5 9-5"/><path d="M3 17l9 5 9-5"/></svg>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <h3 class="truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $item['name'] }}</h3>
                                    @if (! empty($item['latest_version']))
                                        <span class="shrink-0 text-[11px] font-medium text-gray-400 dark:text-gray-500">v{{ $item['latest_version'] }}</span>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ $typeLabel }}</p>
                            </div>
                        </div>

                        <div class="shrink-0">
                            @include('filament.pages.partials.marketplace-state-badge', ['state' => $itemState])
                        </div>
                    </div>

                    <p class="mt-3.5 flex-1 text-sm leading-relaxed text-gray-600 dark:text-gray-400">{{ $item['summary'] ?? '' }}</p>

                    <div class="mkt-footer mt-5 flex items-center justify-between gap-3 pt-4">
                        <div class="flex items-baseline gap-2">
                            <span class="text-lg font-semibold tracking-tight text-gray-950 dark:text-white">{{ $formattedPrice }}</span>
                            @if ($previewUrl)
                                <button
                                    type="button"
                                    class="text-xs font-medium text-gray-500 underline-offset-4 hover:text-gray-900 hover:underline dark:text-gray-400 dark:hover:text-white"
                                    @click="openPreview(@js($previewUrl), @js($item['name']))"
                                >
                                    Preview
                                </button>
                            @elseif ($productUrl)
                                <a href="{{ $productUrl }}" target="_blank" rel="noopener noreferrer" class="text-xs font-medium text-gray-500 underline-offset-4 hover:text-gray-900 hover:underline dark:text-gray-400 dark:hover:text-white">
                                    Details
                                </a>
                            @endif
                        </div>

                        <div class="shrink-0">
                            @include('filament.pages.partials.marketplace-state-actions', [
                                'state' => $itemState,
                                'slug' => $item['slug'],
                                'checkoutUrl' => $checkoutUrl,
                                'installingSlug' => $installingSlug,
                                'compact' => true,
                            ])
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500 dark:border-white/10 md:col-span-2 xl:col-span-3">
                    No products are available right now.
                </div>
            @endforelse
        </div>
        @endif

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

        @if ($detailSlug && $this->selectedProduct)
            @php $detail = $this->selectedProduct; @endphp
            <div
                role="dialog"
                aria-modal="true"
                aria-label="{{ $detail['name'] ?? 'Product details' }}"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                wire:click.self="closeDetail"
            >
                <div class="w-full max-w-xl overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-900">
                    <div class="flex items-center justify-between border-b border-gray-200 px-5 py-3.5 dark:border-gray-700">
                        <div>
                            <h3 class="text-sm font-bold text-gray-950 dark:text-white">{{ $detail['name'] ?? '' }}</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $detail['category'] ?? 'General' }} · v{{ $detail['version'] ?? '1.0.0' }}
                                @if (! empty($detail['type'])) · {{ ucfirst(str_replace('_', ' ', (string) $detail['type'])) }} @endif
                            </p>
                        </div>
                        <button type="button" wire:click="closeDetail" class="rounded-lg px-2.5 py-1 text-xs font-semibold text-gray-500 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">
                            Close
                        </button>
                    </div>
                    <div class="max-h-[70vh] space-y-3 overflow-y-auto p-5 text-sm text-gray-700 dark:text-gray-200">
                        @if (! empty($detail['featured_image']))
                            <img src="{{ $detail['featured_image'] }}" alt="{{ $detail['name'] ?? '' }}" class="max-h-52 w-full rounded-xl object-cover" loading="lazy" />
                        @endif
                        <p>{{ $detail['description'] ?? $detail['short_description'] ?? '' }}</p>
                        @if (! empty($detail['compatibility']))
                            <p class="text-xs text-gray-500"><strong>Compatibility:</strong> {{ $detail['compatibility'] }}</p>
                        @endif
                        @if (! empty($detail['screenshots']) && is_array($detail['screenshots']))
                            <div class="grid grid-cols-2 gap-2">
                                @foreach ($detail['screenshots'] as $shot)
                                    <img src="{{ $shot }}" alt="Screenshot" class="h-28 w-full rounded-lg border border-gray-200 object-cover dark:border-gray-700" loading="lazy" />
                                @endforeach
                            </div>
                        @endif
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-200 pt-3 dark:border-gray-700">
                            <span class="text-sm font-bold text-gray-900 dark:text-white">
                                {{ $detail['price_formatted'] ?? (! empty($detail['is_free']) ? 'Free' : 'Premium') }}
                            </span>
                            <div class="flex items-center gap-2">
                                @if (! empty($detail['demo_url']))
                                    <a href="{{ $detail['demo_url'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-800">
                                        Live Demo
                                    </a>
                                @endif
                                <x-filament::button size="sm" wire:click="installProduct('{{ $detail['slug'] }}')">
                                    Install
                                </x-filament::button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
