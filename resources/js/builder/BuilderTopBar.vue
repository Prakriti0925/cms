<script setup lang="ts">
import type { BuilderMode, Viewport } from './types';

defineProps<{
    pagesIndexUrl: string;
    pageTitle: string;
    viewport: Viewport;
    dirty: boolean;
    statusMessage: string;
    canUndo: boolean;
    canRedo: boolean;
    hasSelectedBlock: boolean;
    readOnly: boolean;
    revisionsCount: number;
    mode: BuilderMode;
    saving: boolean;
    canPublish: boolean;
    saveMenuOpen: boolean;
    saveMenuPos: { top: number; right: number };
}>();

const emit = defineEmits<{
    (e: 'update:viewport', value: Viewport): void;
    (e: 'undo'): void;
    (e: 'redo'): void;
    (e: 'saveTemplate'): void;
    (e: 'openHistory'): void;
    (e: 'toggleMode'): void;
    (e: 'toggleSaveMenu', rect: DOMRect | null): void;
    (e: 'closeSaveMenu'): void;
    (e: 'saveDraft'): void;
    (e: 'openPublish'): void;
}>();

function onSaveMenuClick(event: MouseEvent): void {
    const el = event.currentTarget as HTMLElement | null;
    emit('toggleSaveMenu', el ? el.getBoundingClientRect() : null);
}
</script>

<template>
    <div
        class="border-b border-gray-200 dark:border-gray-700"
        style="display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: center; gap: 0.75rem; padding-bottom: 0.75rem; overflow-x: auto;"
    >
        <div style="display: flex; align-items: center; gap: 0.45rem; flex-shrink: 0; white-space: nowrap; justify-self: start;">
            <a :href="pagesIndexUrl" class="text-xs font-semibold text-primary-600 hover:underline">&larr; Pages</a>
            <span class="text-xs text-gray-600 dark:text-gray-300">/ visual builder</span>
            <span class="text-gray-500 dark:text-gray-400">/</span>
            <h2 class="text-base font-bold tracking-tight" style="margin: 0;">{{ pageTitle }}</h2>
        </div>

        <div style="display: flex; align-items: center; justify-content: center; flex-shrink: 0; justify-self: center;">
            <div class="inline-flex items-center gap-0.5 rounded-md border border-gray-200 bg-white p-0.5 dark:border-gray-700 dark:bg-gray-900">
                <button
                    type="button"
                    @click="emit('update:viewport', 'desktop')"
                    title="Desktop (1440px)"
                    aria-label="Desktop viewport"
                    :style="viewport === 'desktop' ? 'background: #4f46e5; color: #fff;' : ''"
                    class="inline-flex items-center justify-center rounded p-1.5"
                >
                    <svg width="15" height="15" style="width: 15px; height: 15px; flex-shrink: 0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                </button>
                <button
                    type="button"
                    @click="emit('update:viewport', 'tablet')"
                    title="Tablet (768px)"
                    aria-label="Tablet viewport"
                    :style="viewport === 'tablet' ? 'background: #4f46e5; color: #fff;' : ''"
                    class="inline-flex items-center justify-center rounded p-1.5"
                >
                    <svg width="15" height="15" style="width: 15px; height: 15px; flex-shrink: 0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><line x1="18" y1="12" x2="18.01" y2="12"/></svg>
                </button>
                <button
                    type="button"
                    @click="emit('update:viewport', 'mobile')"
                    title="Mobile (390px)"
                    aria-label="Mobile viewport"
                    :style="viewport === 'mobile' ? 'background: #4f46e5; color: #fff;' : ''"
                    class="inline-flex items-center justify-center rounded p-1.5"
                >
                    <svg width="15" height="15" style="width: 15px; height: 15px; flex-shrink: 0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2"/><line x1="10" y1="18" x2="14" y2="18"/></svg>
                </button>
            </div>
        </div>

        <div style="display: flex; flex-wrap: nowrap; align-items: center; gap: 0.35rem; flex-shrink: 0; justify-self: end;">
            <span role="status" aria-live="polite" class="text-xs font-medium" style="white-space: nowrap;" :class="dirty ? 'text-amber-700 dark:text-amber-400' : 'text-gray-600 dark:text-gray-300'">
                {{ dirty ? 'Unsaved changes' : (statusMessage || 'All changes saved') }}
            </span>

            <button type="button" @click="emit('undo')" :disabled="!canUndo" title="Undo" style="padding: 0.35rem 0.55rem;" class="rounded-lg border border-gray-200 bg-white text-xs font-semibold shadow-sm disabled:opacity-40 dark:border-gray-700 dark:bg-gray-900">Undo</button>
            <button type="button" @click="emit('redo')" :disabled="!canRedo" title="Redo" style="padding: 0.35rem 0.55rem;" class="rounded-lg border border-gray-200 bg-white text-xs font-semibold shadow-sm disabled:opacity-40 dark:border-gray-700 dark:bg-gray-900">Redo</button>
            <button type="button" :disabled="!hasSelectedBlock || readOnly" @click="emit('saveTemplate')" style="padding: 0.35rem 0.6rem;" class="rounded-lg border border-gray-200 bg-white text-xs font-semibold shadow-sm disabled:opacity-40 dark:border-gray-700 dark:bg-gray-900">Save template</button>
            <button type="button" @click="emit('openHistory')" style="padding: 0.35rem 0.6rem;" class="rounded-lg border border-gray-200 bg-white text-xs font-semibold shadow-sm dark:border-gray-700 dark:bg-gray-900">History ({{ revisionsCount }})</button>
            <button type="button" @click="emit('toggleMode')" style="padding: 0.35rem 0.6rem;" class="rounded-lg border border-gray-200 bg-white text-xs font-semibold shadow-sm dark:border-gray-700 dark:bg-gray-900">
                {{ mode === 'edit' ? 'Preview' : 'Back to Edit' }}
            </button>
            <div style="position: relative;">
                <button
                    type="button"
                    @click="onSaveMenuClick"
                    :disabled="saving || readOnly"
                    aria-haspopup="menu"
                    :aria-expanded="saveMenuOpen"
                    style="padding: 0.35rem 0.75rem; background: #4f46e5; color: #fff; display: inline-flex; align-items: center; gap: 0.3rem;"
                    class="rounded-lg text-xs font-semibold shadow-sm disabled:opacity-40 hover:opacity-95"
                >
                    {{ saving ? 'Saving...' : 'Save' }}
                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div v-if="saveMenuOpen" @click="emit('closeSaveMenu')" style="position: fixed; inset: 0; z-index: 40;"></div>
                <div
                    v-if="saveMenuOpen"
                    role="menu"
                    :style="{ position: 'fixed', top: saveMenuPos.top + 'px', right: saveMenuPos.right + 'px', zIndex: 50, width: '12rem', overflow: 'hidden' }"
                    class="rounded-xl border border-gray-200 bg-white p-1 shadow-lg dark:border-gray-700 dark:bg-gray-900"
                >
                    <button
                        type="button"
                        role="menuitem"
                        @click="emit('saveDraft'); emit('closeSaveMenu')"
                        :disabled="saving || readOnly"
                        class="w-full rounded-lg px-3 py-2 text-left text-xs font-semibold hover:bg-gray-100 disabled:opacity-40 dark:hover:bg-gray-800"
                    >
                        Save draft
                    </button>
                    <button
                        v-if="canPublish"
                        type="button"
                        role="menuitem"
                        @click="emit('openPublish'); emit('closeSaveMenu')"
                        :disabled="saving || readOnly"
                        class="w-full rounded-lg px-3 py-2 text-left text-xs font-semibold hover:bg-gray-100 disabled:opacity-40 dark:hover:bg-gray-800"
                    >
                        Save &amp; publish
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
