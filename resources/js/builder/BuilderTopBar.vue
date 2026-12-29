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
    (e: 'openTemplates'): void;
    (e: 'openDesignSystem'): void;
    (e: 'openDiagnostics'): void;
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
    <header
        data-builder-topbar="true"
        class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200/90 bg-white px-3 py-2 shadow-xs dark:border-slate-700/90 dark:bg-slate-900"
    >
        <!-- Left: Navigation & Page Status -->
        <div class="flex min-w-0 items-center gap-2">
            <a
                :href="pagesIndexUrl"
                class="inline-flex shrink-0 items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white"
            >
                <span aria-hidden="true">&larr;</span> Pages
            </a>
            <span class="h-4 w-px shrink-0 bg-slate-200 dark:bg-slate-700" aria-hidden="true"></span>
            <h2 class="max-w-[180px] truncate text-xs font-semibold text-slate-900 dark:text-white" :title="pageTitle">
                {{ pageTitle }}
            </h2>
            <span
                role="status"
                aria-live="polite"
                class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-medium"
                :class="dirty
                    ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'
                    : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300'"
            >
                <span class="h-1.5 w-1.5 rounded-full" :class="dirty ? 'bg-amber-500' : 'bg-emerald-500'"></span>
                {{ dirty ? 'Unsaved' : (statusMessage || 'Saved') }}
            </span>
        </div>

        <!-- Center: Viewport Switcher -->
        <div class="flex shrink-0 items-center">
            <div class="inline-flex items-center gap-0.5 rounded-lg bg-slate-100 p-0.5 dark:bg-slate-800">
                <button
                    type="button"
                    @click="emit('update:viewport', 'desktop')"
                    title="Desktop (1440px)"
                    aria-label="Desktop viewport"
                    :class="viewport === 'desktop'
                        ? 'bg-white text-indigo-600 shadow-xs dark:bg-slate-900 dark:text-indigo-400'
                        : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                    class="inline-flex items-center justify-center rounded-md p-1.5 transition"
                >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                </button>
                <button
                    type="button"
                    @click="emit('update:viewport', 'tablet')"
                    title="Tablet (768px)"
                    aria-label="Tablet viewport"
                    :class="viewport === 'tablet'
                        ? 'bg-white text-indigo-600 shadow-xs dark:bg-slate-900 dark:text-indigo-400'
                        : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                    class="inline-flex items-center justify-center rounded-md p-1.5 transition"
                >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><line x1="18" y1="12" x2="18.01" y2="12"/></svg>
                </button>
                <button
                    type="button"
                    @click="emit('update:viewport', 'mobile')"
                    title="Mobile (390px)"
                    aria-label="Mobile viewport"
                    :class="viewport === 'mobile'
                        ? 'bg-white text-indigo-600 shadow-xs dark:bg-slate-900 dark:text-indigo-400'
                        : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                    class="inline-flex items-center justify-center rounded-md p-1.5 transition"
                >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2"/><line x1="10" y1="18" x2="14" y2="18"/></svg>
                </button>
            </div>
        </div>

        <!-- Right: History, Global Tools & Save/Publish -->
        <div class="flex shrink-0 items-center gap-1.5">
            <!-- Undo / Redo -->
            <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white p-0.5 dark:border-slate-700 dark:bg-slate-800">
                <button
                    type="button"
                    @click="emit('undo')"
                    :disabled="!canUndo"
                    title="Undo (Ctrl+Z)"
                    aria-label="Undo"
                    class="rounded-md px-2 py-1 text-[11px] font-medium text-slate-700 transition hover:bg-slate-100 disabled:opacity-35 dark:text-slate-200 dark:hover:bg-slate-700"
                >
                    Undo
                </button>
                <button
                    type="button"
                    @click="emit('redo')"
                    :disabled="!canRedo"
                    title="Redo (Ctrl+Y)"
                    aria-label="Redo"
                    class="rounded-md px-2 py-1 text-[11px] font-medium text-slate-700 transition hover:bg-slate-100 disabled:opacity-35 dark:text-slate-200 dark:hover:bg-slate-700"
                >
                    Redo
                </button>
            </div>

            <span class="h-4 w-px bg-slate-200 dark:bg-slate-700" aria-hidden="true"></span>

            <!-- Global Tools -->
            <button
                type="button"
                data-open-templates="true"
                @click="emit('openTemplates')"
                title="Browse Prebuilt Sections, Pages & Layouts"
                class="whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            >
                Templates
            </button>
            <button
                type="button"
                data-open-design-system="true"
                @click="emit('openDesignSystem')"
                title="Global Design System & Theme Manager"
                class="whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            >
                Design System
            </button>
            <button
                type="button"
                data-open-diagnostics="true"
                @click="emit('openDiagnostics')"
                title="Accessibility, Performance & Visual Quality Audit"
                class="whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            >
                Audit
            </button>
            <button
                type="button"
                @click="emit('openHistory')"
                title="Revision History"
                class="whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            >
                History ({{ revisionsCount }})
            </button>
            <button
                type="button"
                @click="emit('toggleMode')"
                class="whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            >
                {{ mode === 'edit' ? 'Preview' : 'Edit' }}
            </button>

            <!-- Primary Save / Publish Dropdown -->
            <div class="relative">
                <button
                    type="button"
                    @click="onSaveMenuClick"
                    :disabled="saving || readOnly"
                    aria-haspopup="menu"
                    :aria-expanded="saveMenuOpen"
                    style="background: #4f46e5; color: #fff;"
                    class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-1.5 text-[11px] font-semibold shadow-xs transition hover:opacity-95 disabled:opacity-40"
                >
                    {{ saving ? 'Saving…' : 'Save' }}
                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div v-if="saveMenuOpen" @click="emit('closeSaveMenu')" style="position: fixed; inset: 0; z-index: 40;"></div>
                <div
                    v-if="saveMenuOpen"
                    role="menu"
                    :style="{ position: 'fixed', top: saveMenuPos.top + 'px', right: saveMenuPos.right + 'px', zIndex: 50, width: '12rem', overflow: 'hidden' }"
                    class="rounded-xl border border-slate-200 bg-white p-1 shadow-xl dark:border-slate-700 dark:bg-slate-900"
                >
                    <button
                        type="button"
                        role="menuitem"
                        :disabled="saving || readOnly"
                        @click="emit('saveDraft')"
                        class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 transition hover:bg-slate-100 disabled:opacity-40 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        <span>Save Draft</span>
                        <span class="text-[10px] text-slate-400">Ctrl+S</span>
                    </button>
                    <button
                        type="button"
                        role="menuitem"
                        :disabled="!hasSelectedBlock || readOnly"
                        @click="emit('saveTemplate')"
                        class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 transition hover:bg-slate-100 disabled:opacity-40 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        <span>Save Block Template</span>
                    </button>
                    <button
                        v-if="canPublish"
                        type="button"
                        role="menuitem"
                        :disabled="saving || readOnly"
                        @click="emit('openPublish')"
                        class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-xs font-semibold text-indigo-600 transition hover:bg-indigo-50 disabled:opacity-40 dark:text-indigo-400 dark:hover:bg-indigo-950/60"
                    >
                        <span>Publish Page</span>
                    </button>
                </div>
            </div>
        </div>
    </header>
</template>
