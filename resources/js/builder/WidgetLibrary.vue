<script setup lang="ts">
import type { WidgetDefinition } from './types';

defineProps<{
    widgets: WidgetDefinition[];
    categories: string[];
    selectedCategory: string;
    search: string;
    readOnly: boolean;
    hasLockedProWidgets: boolean;
    licenseNotice: string;
    licensesUrl: string;
    isWidgetLocked: (widget: WidgetDefinition) => boolean;
}>();

const emit = defineEmits<{
    (e: 'update:search', value: string): void;
    (e: 'update:selectedCategory', value: string): void;
    (e: 'add', widget: WidgetDefinition): void;
    (e: 'dragStart', event: DragEvent, type: string): void;
    (e: 'dragEnd'): void;
}>();
</script>

<template>
    <div style="display: flex; flex-direction: column; gap: 0.6rem; flex: 1; min-height: 0;">
        <input
            :value="search"
            @input="emit('update:search', ($event.target as HTMLInputElement).value)"
            type="search"
            placeholder="Search widgets..."
            aria-label="Search widgets"
            data-widget-search="true"
            style="padding: 0.4rem 0.6rem;"
            class="w-full rounded-lg border border-gray-200 text-xs dark:border-gray-700 dark:bg-gray-800"
        />

        <p class="text-[10px] text-gray-500 dark:text-gray-400">
            Click or drag a widget onto the canvas.
        </p>

        <div style="display: flex; flex-wrap: wrap; gap: 0.3rem;">
            <button
                v-for="cat in categories"
                :key="cat"
                type="button"
                @click="emit('update:selectedCategory', cat)"
                :style="selectedCategory === cat ? 'background: #4f46e5; color: #fff;' : ''"
                :class="selectedCategory === cat ? '' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300'"
                class="rounded-md px-2 py-0.5 text-[10px] font-semibold capitalize transition"
            >{{ cat }}</button>
        </div>

        <div v-if="hasLockedProWidgets" class="rounded-md border border-amber-200 bg-amber-50 px-2.5 py-2 text-[11px] leading-4 text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
            Pro widgets are locked.
            <a v-if="licensesUrl" :href="licensesUrl" target="_blank" rel="noopener" class="font-semibold underline">Activate a license</a>
        </div>
        <div v-if="licenseNotice" class="rounded-md border border-indigo-200 bg-indigo-50 px-2.5 py-2 text-[11px] leading-4 text-indigo-900 dark:border-indigo-900 dark:bg-indigo-950/40 dark:text-indigo-200">
            {{ licenseNotice }}
            <a v-if="licensesUrl" :href="licensesUrl" target="_blank" rel="noopener" class="font-semibold underline">Open Licenses</a>
        </div>

        <div
            v-if="widgets.length === 0"
            data-widget-empty="true"
            class="rounded-lg border border-dashed border-gray-300 px-3 py-6 text-center text-xs text-gray-500 dark:border-gray-700 dark:text-gray-400"
        >
            No widgets found. Try another search.
        </div>

        <div
            v-else
            style="display: flex; flex-direction: column; gap: 0.4rem; flex: 1; min-height: 0; overflow-y: auto; padding-right: 0.2rem;"
        >
            <div
                v-for="w in widgets"
                :key="w.type"
                role="button"
                tabindex="0"
                :title="isWidgetLocked(w) ? `${w.label} — Pro license required` : `Add ${w.label}`"
                :draggable="!readOnly && !isWidgetLocked(w)"
                @dragstart="emit('dragStart', $event, w.type)"
                @dragend="emit('dragEnd')"
                @click="emit('add', w)"
                @keydown.enter.prevent="emit('add', w)"
                @keydown.space.prevent="emit('add', w)"
                style="display: flex; align-items: center; gap: 0.55rem; padding: 0.45rem 0.6rem; user-select: none;"
                :class="isWidgetLocked(w)
                    ? 'w-full cursor-not-allowed rounded-lg border border-amber-200 bg-amber-50/60 text-left text-xs font-semibold opacity-80 dark:border-amber-900 dark:bg-amber-950/30'
                    : 'w-full cursor-grab rounded-lg border border-gray-200 bg-white text-left text-xs font-medium text-gray-800 transition hover:border-primary-500 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100'"
            >
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 6px; font-size: 0.75rem; pointer-events: none;" class="bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300">{{ isWidgetLocked(w) ? '×' : '+' }}</span>
                <span class="flex-1 truncate" style="pointer-events: none;">{{ w.label }}</span>
                <span v-if="w.requires_product" class="rounded px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide" :class="isWidgetLocked(w) ? 'bg-amber-200 text-amber-900 dark:bg-amber-900 dark:text-amber-100' : 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-200'">Pro</span>
            </div>
        </div>
    </div>
</template>
