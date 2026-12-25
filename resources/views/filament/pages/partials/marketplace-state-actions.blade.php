@php
    $installing = ($installingSlug ?? null) === $slug;
    $size = ($compact ?? false) ? 'px-3 py-2 text-xs' : 'px-3 py-2.5 text-sm';
@endphp

@if ($state['can_install'])
    <button
        type="button"
        wire:click="installProduct(@js($slug))"
        @disabled($installing)
        class="inline-flex w-full items-center justify-center rounded-lg bg-primary-600 {{ $size }} font-semibold text-white transition hover:bg-primary-500 disabled:cursor-wait disabled:opacity-70"
    >
        {{ $installing ? 'Installing...' : $state['action_label'] }}
    </button>
@elseif ($state['action'] === 'refresh')
    <button
        type="button"
        wire:click="syncCatalog"
        class="inline-flex w-full items-center justify-center rounded-lg bg-amber-600 {{ $size }} font-semibold text-white transition hover:bg-amber-500"
    >
        Confirming Payment (Refresh)
    </button>
@elseif ($state['action'] === 'purchase' && $checkoutUrl)
    <a
        href="{{ $checkoutUrl }}"
        class="inline-flex w-full items-center justify-center rounded-lg bg-primary-600 {{ $size }} font-semibold text-white transition hover:bg-primary-500"
    >
        {{ $state['action_label'] }}
    </a>
@elseif ($state['state'] === 'installed')
    <span class="inline-flex w-full items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 {{ $size }} font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
        Installed v{{ $state['installed_version'] }}
    </span>
@endif
