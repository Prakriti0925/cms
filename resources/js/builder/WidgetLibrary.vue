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
    <div style="display: flex; flex-direction: column; gap: 0.65rem;">
        <input
            :value="search"
            @input="emit('update:search', ($event.target as HTMLInputElement).value)"
            type="search"
            placeholder="Search widgets..."
            style="padding: 0.35rem 0.55rem;"
            class="w-full rounded-lg border border-gray-200 text-xs dark:border-gray-700 dark:bg-gray-800"
        />
        <div style="display: flex; flex-wrap: wrap; gap: 0.3rem;">
            <button
                v-for="cat in categories"
                :key="cat"
                type="button"
                @click="emit('update:selectedCategory', cat)"
                :style="selectedCategory === cat ? 'background: #4f46e5; color: #fff;' : ''"
                :class="selectedCategory === cat ? '' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'"
                class="rounded-md px-2 py-1 text-[11px] font-semibold capitalize"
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

        <div style="display: flex; flex-direction: column; gap: 0.45rem; max-height: 58vh; overflow-y: scroll; padding-right: 0.25rem; scrollbar-width: thin;">
            <div
                v-for="w in widgets"
                :key="w.type"
                role="button"
                tabindex="0"
                :title="isWidgetLocked(w) ? `${w.label} — Pro license required` : w.label"
                :draggable="!readOnly && !isWidgetLocked(w)"
                @dragstart="emit('dragStart', $event, w.type)"
                @dragend="emit('dragEnd')"
                @click="emit('add', w)"
                @keydown.enter.prevent="emit('add', w)"
                @keydown.space.prevent="emit('add', w)"
                style="display: flex; align-items: center; gap: 0.6rem; padding: 0.5rem 0.65rem; user-select: none;"
                :class="isWidgetLocked(w)
                    ? 'w-full cursor-not-allowed rounded-lg border border-amber-200 bg-amber-50/60 text-left text-xs font-semibold opacity-80 dark:border-amber-900 dark:bg-amber-950/30'
                    : 'w-full cursor-grab rounded-lg border border-gray-200 text-left text-xs font-semibold hover:border-indigo-400 dark:border-gray-700 dark:bg-gray-800'"
            >
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 6px; font-size: 0.75rem; pointer-events: none;" class="bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300">{{ isWidgetLocked(w) ? '×' : '+' }}</span>
                <span class="flex-1 truncate" style="pointer-events: none;">{{ w.label }}</span>
                <span v-if="w.requires_product" class="rounded px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide" :class="isWidgetLocked(w) ? 'bg-amber-200 text-amber-900 dark:bg-amber-900 dark:text-amber-100' : 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-200'">Pro</span>
            </div>
        </div>
    </div>
</template>
