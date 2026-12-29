<script setup lang="ts">
import { computed, ref } from 'vue';
import {
    THEME_PRESETS,
    applyThemePreset,
    exportDesignSystemJson,
    importDesignSystemJson,
} from './designSystemEngine';

export interface DesignTokens {
    colors: Record<string, string>;
    spacing: Record<string, string>;
    radii: Record<string, string>;
    shadows: Record<string, string>;
}

const props = defineProps<{
    tokens: DesignTokens;
}>();

const emit = defineEmits<{
    (e: 'updateTokens', tokens: DesignTokens): void;
    (e: 'applyToken', prop: string, cssVar: string): void;
}>();

const activeTab = ref<'colors' | 'spacing' | 'radii' | 'shadows' | 'themes'>('colors');
const tokenSearch = ref('');
const newKey = ref('');
const newValue = ref('');
const importText = ref('');
const importStatus = ref('');

const filteredEntries = computed(() => {
    if (activeTab.value === 'themes') return [];
    const entries = Object.entries(props.tokens[activeTab.value] ?? {});
    const q = tokenSearch.value.trim().toLowerCase();
    if (!q) return entries;
    return entries.filter(([k, v]) => k.toLowerCase().includes(q) || String(v).toLowerCase().includes(q));
});

function selectThemePreset(presetId: string): void {
    emit('updateTokens', applyThemePreset(props.tokens, presetId));
}

function handleExportJson(): void {
    importText.value = exportDesignSystemJson(props.tokens);
    importStatus.value = 'Exported current theme JSON.';
}

function handleImportJson(): void {
    const parsed = importDesignSystemJson(importText.value);
    if (!parsed) {
        importStatus.value = 'Invalid or unsafe theme JSON.';
        return;
    }
    emit('updateTokens', {
        colors: { ...props.tokens.colors, ...parsed.colors },
        spacing: { ...props.tokens.spacing, ...parsed.spacing },
        radii: { ...props.tokens.radii, ...parsed.radii },
        shadows: { ...props.tokens.shadows, ...parsed.shadows },
    });
    importStatus.value = 'Theme JSON imported.';
}

function updateEntry(group: keyof DesignTokens, key: string, value: string): void {
    emit('updateTokens', {
        ...props.tokens,
        [group]: { ...props.tokens[group], [key]: value },
    });
}

function removeEntry(group: keyof DesignTokens, key: string): void {
    const next = { ...props.tokens[group] };
    delete next[key];
    emit('updateTokens', { ...props.tokens, [group]: next });
}

function addEntry(): void {
    const slug = newKey.value.trim().toLowerCase().replace(/[^a-z0-9-]+/g, '-').replace(/^-|-$/g, '');
    const val = newValue.value.trim();
    if (!slug || !val || activeTab.value === 'themes') return;
    updateEntry(activeTab.value, slug, val);
    newKey.value = '';
    newValue.value = '';
}
</script>

<template>
    <div class="space-y-3 text-xs">
        <div class="grid grid-cols-5 gap-1 rounded-lg bg-gray-100 p-1 dark:bg-gray-800">
            <button
                v-for="tab in (['colors', 'spacing', 'radii', 'shadows', 'themes'] as const)"
                :key="tab"
                type="button"
                :data-ds-tab="tab"
                @click="activeTab = tab"
                :class="activeTab === tab ? 'bg-primary-600 text-white' : 'text-gray-600 dark:text-gray-300'"
                class="rounded-md py-1 text-[10px] font-semibold capitalize transition"
            >
                {{ tab }}
            </button>
        </div>

        <div v-if="activeTab === 'themes'" class="space-y-2 rounded-xl border border-gray-200 p-2.5 dark:border-gray-700" data-ds-themes-tab="true">
            <div class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Theme Variants (Light / Dark)</div>
            <div class="grid grid-cols-3 gap-1.5">
                <button
                    v-for="preset in THEME_PRESETS"
                    :key="preset.id"
                    type="button"
                    :data-theme-preset="preset.id"
                    @click="selectThemePreset(preset.id)"
                    class="rounded-lg border border-gray-200 p-2 text-left hover:border-indigo-500 dark:border-gray-700"
                >
                    <div class="text-[10px] font-semibold">{{ preset.name }}</div>
                    <div class="mt-1 flex gap-1">
                        <span class="h-3 w-3 rounded-full border" :style="{ background: preset.tokens.colors.primary }"></span>
                        <span class="h-3 w-3 rounded-full border" :style="{ background: preset.tokens.colors.background }"></span>
                        <span class="h-3 w-3 rounded-full border" :style="{ background: preset.tokens.colors.accent }"></span>
                    </div>
                </button>
            </div>
            <div class="space-y-1 border-t border-gray-200 pt-2 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold uppercase text-gray-500">Import / Export JSON</span>
                    <div class="flex gap-1">
                        <button type="button" data-ds-export="true" @click="handleExportJson" class="rounded bg-gray-100 px-2 py-0.5 text-[10px] font-semibold dark:bg-gray-800">Export</button>
                        <button type="button" data-ds-import="true" @click="handleImportJson" class="rounded bg-indigo-600 px-2 py-0.5 text-[10px] font-semibold text-white">Import</button>
                    </div>
                </div>
                <textarea v-model="importText" rows="3" placeholder="Paste theme JSON here..." class="w-full rounded border border-gray-300 p-1.5 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800"></textarea>
                <p v-if="importStatus" class="text-[10px] text-indigo-600 dark:text-indigo-400">{{ importStatus }}</p>
            </div>
        </div>

        <!-- Live Design System Preview -->
        <div
            class="rounded-xl border border-gray-200 p-3 dark:border-gray-700"
            :style="{
                backgroundColor: tokens.colors?.surface || '#f8fafc',
                color: tokens.colors?.text || '#0f172a',
                borderRadius: tokens.radii?.md || '0.5rem',
                boxShadow: tokens.shadows?.sm || 'none',
            }"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider" :style="{ color: tokens.colors?.muted || '#64748b' }">Live Token Preview</p>
                    <p class="text-sm font-bold">Design System Heading</p>
                </div>
                <span
                    class="inline-block px-3 py-1 text-[11px] font-semibold text-white"
                    :style="{
                        backgroundColor: tokens.colors?.primary || '#2563eb',
                        borderRadius: tokens.radii?.md || '0.5rem',
                        boxShadow: tokens.shadows?.md || 'none',
                    }"
                >
                    Primary CTA
                </span>
            </div>
        </div>

        <input
            v-model="tokenSearch"
            type="search"
            placeholder="Search tokens…"
            aria-label="Search design tokens"
            class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-[11px] dark:border-gray-700 dark:bg-gray-800"
        />

        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
            <div
                v-for="[key, val] in filteredEntries"
                :key="key"
                class="flex min-w-0 items-center gap-2 rounded-lg border border-gray-200 bg-gray-50/50 p-2 dark:border-gray-700 dark:bg-gray-800/40"
            >
                <input
                    v-if="activeTab === 'colors'"
                    type="color"
                    :value="val.startsWith('#') ? val : '#2563eb'"
                    @change="updateEntry('colors', String(key), ($event.target as HTMLInputElement).value)"
                    :aria-label="`Color ${key}`"
                    class="h-7 w-7 shrink-0 cursor-pointer rounded border border-gray-300 bg-transparent p-0"
                />
                <span class="w-20 shrink-0 truncate font-mono text-[11px] font-semibold text-gray-700 dark:text-gray-200" :title="String(key)">{{ key }}</span>
                <input
                    type="text"
                    :value="val"
                    @change="updateEntry(activeTab, String(key), ($event.target as HTMLInputElement).value)"
                    :aria-label="`Value for ${key}`"
                    class="min-w-0 flex-1 rounded border border-gray-300 bg-white px-2 py-1 font-mono text-[11px] dark:border-gray-700 dark:bg-gray-900"
                />
                <button
                    type="button"
                    @click="removeEntry(activeTab, String(key))"
                    class="shrink-0 px-1 text-sm text-gray-400 hover:text-red-500"
                    :aria-label="`Delete token ${key}`"
                >
                    &times;
                </button>
            </div>
        </div>

        <div class="flex gap-1 border-t border-gray-200 pt-2 dark:border-gray-700">
            <input v-model="newKey" type="text" placeholder="Token key" class="w-24 rounded border border-gray-300 px-1.5 py-1 text-[10px] dark:border-gray-700 dark:bg-gray-800" />
            <input v-model="newValue" type="text" placeholder="Value" @keyup.enter="addEntry" class="min-w-0 flex-1 rounded border border-gray-300 px-1.5 py-1 text-[10px] dark:border-gray-700 dark:bg-gray-800" />
            <button type="button" @click="addEntry" class="shrink-0 rounded bg-primary-600 px-2 py-1 text-[10px] font-semibold text-white">Add</button>
        </div>
    </div>
</template>
