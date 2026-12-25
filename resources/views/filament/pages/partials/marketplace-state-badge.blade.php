@php
    $badgeClass = match ($state['state']) {
        'confirming', 'grace' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
        'install', 'update_available' => 'bg-primary-100 text-primary-800 dark:bg-primary-500/20 dark:text-primary-300',
        'expired' => 'bg-orange-100 text-orange-800 dark:bg-orange-500/20 dark:text-orange-300',
        'revoked' => 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-300',
        'installed' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300',
        default => 'bg-blue-100 text-blue-800 dark:bg-blue-500/20 dark:text-blue-300',
    };
@endphp
<span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide {{ $badgeClass }}">
    {{ $state['label'] }}
</span>
