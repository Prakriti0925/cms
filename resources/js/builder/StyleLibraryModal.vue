<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import type { BlockNode } from './types';
import {
    CURATED_DESIGN_PRESETS,
    createPresetFromBlock,
    duplicatePreset,
    exportPresetsJson,
    importPresetsJson,
    type DesignPreset,
    type PresetCategory,
    type PresetScope,
} from './stylePresetEngine';

const props = defineProps<{
    selectedBlock: BlockNode | null;
    csrfToken?: string;
}>();

const emit = defineEmits<{
    (e: 'applyPreset', payload: { preset: DesignPreset; preserveLocal: boolean }): void;
}>();

const STORAGE_KEY = 'cms_builder_custom_style_presets_v1';
const FAV_KEY = 'cms_builder_fav_style_presets_v1';
const API_BASE = '/admin/api/builder/style-presets';

function loadStored<T>(key: string, fallback: T): T {
    try {
        const raw = localStorage.getItem(key);
        return raw ? (JSON.parse(raw) as T) : fallback;
    } catch {
        return fallback;
    }
}

const serverPresets = ref<DesignPreset[]>([]);
const localLegacyPresets = ref<DesignPreset[]>(loadStored<DesignPreset[]>(STORAGE_KEY, []));
const favoriteIds = ref<string[]>(loadStored<string[]>(FAV_KEY, []));
const recentIds = ref<string[]>([]);
const canShare = ref(true);
const loading = ref(false);
const syncingLocal = ref(false);
const statusBanner = ref('');

const search = ref('');
const activeSection = ref<'All' | 'My Presets' | 'Team Library' | 'Favorites' | 'Recent'>('All');
const activeCategory = ref<string>('All');
const preserveLocal = ref(false);
const newName = ref('');
const newCategory = ref<PresetCategory>('Cards');
const newScope = ref<PresetScope>('global');
const newVisibility = ref<'personal' | 'shared'>('personal');
const jsonBuffer = ref('');
const jsonStatus = ref('');

const categories: string[] = ['All', 'Buttons', 'Cards', 'Containers', 'Headings', 'Text', 'Images', 'Hero', 'Forms'];

function csrfHeader(): string {
    return props.csrfToken
        || document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content
        || '';
}

async function fetchServerPresets(): Promise<void> {
    loading.value = true;
    try {
        const res = await fetch(API_BASE, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });
        if (res.ok) {
            const data = await res.json();
            serverPresets.value = Array.isArray(data.presets) ? data.presets : [];
            canShare.value = Boolean(data.can_share ?? true);
        }
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    void fetchServerPresets();
});

async function createOnServer(preset: DesignPreset, visibility: 'personal' | 'shared'): Promise<DesignPreset | null> {
    const res = await fetch(API_BASE, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfHeader(),
        },
        body: JSON.stringify({
            name: preset.name,
            description: preset.description,
            category: preset.category,
            scope: preset.scope,
            visibility,
            preview_bg: preset.previewBg,
            preview_fg: preset.previewFg,
            style: preset.style,
        }),
    });
    if (!res.ok) return null;
    const data = await res.json();
    return (data.preset as DesignPreset) ?? null;
}

async function syncLocalToServer(): Promise<void> {
    if (localLegacyPresets.value.length === 0 || syncingLocal.value) return;
    syncingLocal.value = true;
    statusBanner.value = '';
    const existingNames = new Set(serverPresets.value.map((p) => p.name.toLowerCase()));
    const remaining: DesignPreset[] = [];
    let synced = 0;

    for (const item of localLegacyPresets.value) {
        if (existingNames.has(item.name.toLowerCase())) continue;
        const saved = await createOnServer(item, 'personal');
        if (saved) {
            serverPresets.value = [saved, ...serverPresets.value];
            synced++;
        } else {
            remaining.push(item);
        }
    }

    localLegacyPresets.value = remaining;
    try {
        if (remaining.length === 0) localStorage.removeItem(STORAGE_KEY);
        else localStorage.setItem(STORAGE_KEY, JSON.stringify(remaining));
    } catch { /* ignore */ }

    statusBanner.value = remaining.length === 0
        ? `Synced ${synced} local preset(s) to server.`
        : `Synced ${synced} preset(s); ${remaining.length} kept locally due to validation/network error.`;
    syncingLocal.value = false;
}

function toggleFavorite(id: string): void {
    const idx = favoriteIds.value.indexOf(id);
    favoriteIds.value = idx === -1 ? [...favoriteIds.value, id] : favoriteIds.value.filter((x) => x !== id);
    try { localStorage.setItem(FAV_KEY, JSON.stringify(favoriteIds.value)); } catch { /* ignore */ }
}

const allPresets = computed<DesignPreset[]>(() => [
    ...serverPresets.value,
    ...localLegacyPresets.value,
    ...CURATED_DESIGN_PRESETS,
]);

const filteredPresets = computed(() => {
    const q = search.value.trim().toLowerCase();
    return allPresets.value.filter((p) => {
        if (activeSection.value === 'My Presets' && !(p.custom && p.visibility !== 'shared')) return false;
        if (activeSection.value === 'Team Library' && p.visibility !== 'shared') return false;
        if (activeSection.value === 'Favorites' && !favoriteIds.value.includes(p.id)) return false;
        if (activeSection.value === 'Recent' && !recentIds.value.includes(p.id)) return false;
        if (activeCategory.value !== 'All' && p.category !== activeCategory.value) return false;
        if (!q) return true;
        return p.name.toLowerCase().includes(q) || p.category.toLowerCase().includes(q) || p.description.toLowerCase().includes(q);
    });
});

function handleApply(preset: DesignPreset): void {
    recentIds.value = [preset.id, ...recentIds.value.filter((x) => x !== preset.id)].slice(0, 8);
    emit('applyPreset', { preset, preserveLocal: preserveLocal.value });
}

async function handleSaveCurrent(): Promise<void> {
    if (!props.selectedBlock || !newName.value.trim()) return;
    const draft = createPresetFromBlock(props.selectedBlock, newName.value, newCategory.value, newScope.value);
    const saved = await createOnServer(draft, newVisibility.value);
    if (saved) {
        serverPresets.value = [saved, ...serverPresets.value];
        statusBanner.value = `Saved "${saved.name}" to ${saved.visibility === 'shared' ? 'Team Library' : 'My Presets'}.`;
        newName.value = '';
        activeSection.value = saved.visibility === 'shared' ? 'Team Library' : 'My Presets';
    } else {
        statusBanner.value = 'Could not save preset to server.';
    }
}

async function handleDuplicate(preset: DesignPreset): Promise<void> {
    const copy = duplicatePreset(preset);
    const saved = await createOnServer(copy, 'personal');
    if (saved) {
        serverPresets.value = [saved, ...serverPresets.value];
        statusBanner.value = `Duplicated as "${saved.name}".`;
    }
}

async function handleDelete(preset: DesignPreset): Promise<void> {
    if (preset.visibility === 'shared' && !window.confirm(`Delete shared team preset "${preset.name}" for all editors?`)) {
        return;
    }
    if (preset.db_id) {
        const res = await fetch(`${API_BASE}/${preset.db_id}`, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfHeader() },
        });
        if (res.ok) {
            serverPresets.value = serverPresets.value.filter((p) => p.db_id !== preset.db_id);
        }
    } else {
        localLegacyPresets.value = localLegacyPresets.value.filter((p) => p.id !== preset.id);
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(localLegacyPresets.value)); } catch { /* ignore */ }
    }
}

function handleExport(): void {
    jsonBuffer.value = exportPresetsJson(allPresets.value);
    jsonStatus.value = `Exported ${allPresets.value.length} preset(s).`;
}

async function handleImport(): Promise<void> {
    const res = importPresetsJson(jsonBuffer.value);
    if (!res.ok) {
        jsonStatus.value = `Import rejected: ${res.error}`;
        return;
    }
    let count = 0;
    for (const item of res.presets) {
        const saved = await createOnServer(item, 'personal');
        if (saved) {
            serverPresets.value = [saved, ...serverPresets.value];
            count++;
        }
    }
    jsonStatus.value = `Imported ${count} preset(s) to database.`;
}
</script>

<template>
    <div data-style-library="true" class="space-y-3.5 text-xs">
        <!-- LocalStorage Migration Banner -->
        <div
            v-if="localLegacyPresets.length > 0"
            data-local-sync-banner="true"
            class="flex items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
        >
            <span>{{ localLegacyPresets.length }} browser-local preset(s) detected.</span>
            <button
                type="button"
                data-sync-local-btn="true"
                :disabled="syncingLocal"
                @click="syncLocalToServer"
                class="rounded bg-amber-600 px-2.5 py-1 text-[10px] font-semibold text-white hover:bg-amber-500 disabled:opacity-50"
            >
                {{ syncingLocal ? 'Syncing…' : 'Sync to Server' }}
            </button>
        </div>

        <p v-if="statusBanner" role="status" class="rounded-md bg-emerald-50 px-2.5 py-1.5 text-[11px] font-medium text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
            {{ statusBanner }}
        </p>

        <!-- Save Current Block as Preset -->
        <div
            v-if="selectedBlock"
            class="flex flex-wrap items-center gap-1.5 rounded-lg border border-gray-200 bg-gray-50 p-2.5 dark:border-gray-700 dark:bg-gray-800/60"
        >
            <input
                v-model="newName"
                type="text"
                placeholder="Save selected block style as preset..."
                data-preset-save-name="true"
                class="min-w-[150px] flex-1 rounded border border-gray-300 bg-white px-2 py-1 text-xs dark:border-gray-700 dark:bg-gray-900"
            />
            <select v-model="newCategory" class="rounded border border-gray-300 bg-white px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-900">
                <option v-for="c in ['Buttons', 'Cards', 'Containers', 'Headings', 'Text', 'Images', 'Hero', 'Forms']" :key="c" :value="c">{{ c }}</option>
            </select>
            <select v-model="newVisibility" data-preset-visibility="true" class="rounded border border-gray-300 bg-white px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-900">
                <option value="personal">Personal</option>
                <option v-if="canShare" value="shared">Shared (Team)</option>
            </select>
            <button
                type="button"
                data-preset-save-btn="true"
                :disabled="!newName.trim()"
                @click="handleSaveCurrent"
                class="rounded bg-primary-600 px-3 py-1 text-xs font-semibold text-white hover:bg-primary-500 disabled:opacity-40"
            >
                Save Preset
            </button>
        </div>

        <!-- Primary Library Sections -->
        <div class="grid grid-cols-5 gap-1 rounded-lg bg-gray-100 p-0.5 dark:bg-gray-800" style="display: grid; grid-template-columns: repeat(5, minmax(0, 1fr));">
            <button
                v-for="sec in (['All', 'My Presets', 'Team Library', 'Favorites', 'Recent'] as const)"
                :key="sec"
                type="button"
                :data-preset-section="sec"
                @click="activeSection = sec"
                class="rounded-md px-1.5 py-1 text-[10px] font-semibold transition"
                :class="activeSection === sec ? 'bg-white text-primary-600 shadow-xs dark:bg-gray-900 dark:text-primary-400' : 'text-gray-600 hover:text-gray-900 dark:text-gray-300'"
            >
                {{ sec }}
            </button>
        </div>

        <!-- Search & Preserve Local -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <input
                v-model="search"
                type="search"
                placeholder="Search presets..."
                data-preset-search="true"
                class="min-w-[160px] flex-1 rounded border border-gray-300 bg-white px-2.5 py-1 text-xs dark:border-gray-700 dark:bg-gray-900"
            />
            <label class="flex items-center gap-1.5 text-[11px] text-gray-600 dark:text-gray-300">
                <input v-model="preserveLocal" type="checkbox" class="rounded" />
                Preserve local overrides
            </label>
        </div>

        <!-- Category Pills -->
        <div class="flex flex-wrap gap-1">
            <button
                v-for="cat in categories"
                :key="cat"
                type="button"
                :data-preset-cat="cat"
                @click="activeCategory = cat"
                class="rounded-full px-2.5 py-0.5 text-[10px] font-semibold transition"
                :class="activeCategory === cat ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300'"
            >
                {{ cat }}
            </button>
        </div>

        <!-- Preset Cards -->
        <p v-if="loading" class="py-4 text-center text-gray-400">Loading shared presets…</p>
        <div v-else-if="filteredPresets.length === 0" class="rounded-lg border border-dashed border-gray-300 p-6 text-center text-gray-500 dark:border-gray-700">
            No presets match your filter.
        </div>
        <div v-else class="grid max-h-64 grid-cols-2 gap-2.5 overflow-y-auto pr-1">
            <div
                v-for="preset in filteredPresets"
                :key="preset.id"
                :data-preset-card="preset.id"
                class="flex flex-col justify-between rounded-xl border border-gray-200 bg-white p-2.5 dark:border-gray-700 dark:bg-gray-900"
            >
                <div>
                    <div
                        class="mb-2 flex h-11 items-center justify-center rounded-lg border border-gray-200/60 text-xs font-bold"
                        :style="{ background: preset.previewBg, color: preset.previewFg }"
                    >
                        Aa Preview
                    </div>
                    <div class="flex items-center justify-between gap-1">
                        <span class="truncate font-semibold text-gray-900 dark:text-gray-100">{{ preset.name }}</span>
                        <button
                            type="button"
                            @click="toggleFavorite(preset.id)"
                            class="text-xs"
                            :class="favoriteIds.includes(preset.id) ? 'text-amber-500' : 'text-gray-300 hover:text-amber-400'"
                            title="Toggle favorite"
                        >
                            ★
                        </button>
                    </div>
                    <div class="mt-0.5 flex items-center gap-1 text-[9px] text-gray-500">
                        <span>{{ preset.category }}</span>
                        <span
                            v-if="preset.visibility === 'shared'"
                            class="rounded bg-indigo-50 px-1.5 py-0.5 font-semibold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300"
                        >Team</span>
                        <span
                            v-else-if="preset.custom"
                            class="rounded bg-gray-100 px-1.5 py-0.5 font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                        >Personal</span>
                    </div>
                </div>
                <div class="mt-2 flex items-center justify-between gap-1">
                    <button
                        type="button"
                        :data-preset-apply="preset.id"
                        @click="handleApply(preset)"
                        class="flex-1 rounded bg-primary-600 px-2 py-1 text-[10px] font-semibold text-white hover:bg-primary-500"
                    >
                        Apply
                    </button>
                    <button
                        type="button"
                        @click="handleDuplicate(preset)"
                        class="rounded border border-gray-300 px-1.5 py-1 text-[10px] hover:bg-gray-100 dark:border-gray-700"
                        title="Duplicate preset"
                    >
                        Dup
                    </button>
                    <button
                        v-if="preset.custom"
                        type="button"
                        @click="handleDelete(preset)"
                        class="rounded border border-red-200 px-1.5 py-1 text-[10px] text-red-600 hover:bg-red-50"
                        title="Delete preset"
                    >
                        Del
                    </button>
                </div>
            </div>
        </div>

        <!-- Import / Export JSON -->
        <details class="rounded-lg border border-gray-200 p-2 dark:border-gray-700">
            <summary class="cursor-pointer text-[11px] font-semibold text-gray-700 dark:text-gray-200">
                Import / Export Presets JSON
            </summary>
            <div class="mt-2 space-y-2">
                <textarea
                    v-model="jsonBuffer"
                    rows="3"
                    data-preset-json="true"
                    placeholder="Paste preset JSON here or click Export..."
                    class="w-full rounded border border-gray-300 bg-white p-1.5 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-900"
                ></textarea>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] text-gray-500">{{ jsonStatus }}</span>
                    <div class="flex gap-1.5">
                        <button type="button" data-preset-export="true" @click="handleExport" class="rounded border border-gray-300 px-2 py-1 text-[10px] font-semibold">Export</button>
                        <button type="button" data-preset-import="true" @click="handleImport" class="rounded bg-primary-600 px-2 py-1 text-[10px] font-semibold text-white">Import</button>
                    </div>
                </div>
            </div>
        </details>
    </div>
</template>
