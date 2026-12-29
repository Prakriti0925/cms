<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import type { BlockNode, Breakpoint, StyleState } from './types';
import { compareBreakpointStyles } from './responsiveStyle';
import {
    COMPUTED_STYLE_CATEGORIES,
    buildCascadeEntries,
    type CascadeEntry,
} from './cssCascadeEngine';
import GeneratedCssPanel from './GeneratedCssPanel.vue';

const props = defineProps<{
    block: BlockNode;
    breakpoint: Breakpoint;
    styleState: StyleState;
    canvasFrame: HTMLIFrameElement | null;
}>();

const activeSubTab = ref<'computed' | 'cascade' | 'responsive' | 'generated'>('computed');
const search = ref('');
const computedMap = ref<Record<string, string>>({});
const cssVarsMap = ref<Record<string, string>>({});
const compiledCss = ref('');
const copiedProp = ref<string | null>(null);
let debounceTimer: number | null = null;

function readIframeInspection(): void {
    const doc = props.canvasFrame?.contentDocument;
    const win = props.canvasFrame?.contentWindow;
    if (!doc || !win) {
        computedMap.value = {};
        compiledCss.value = '';
        return;
    }

    const el = doc.querySelector(`[data-cms-block-id="${CSS.escape(props.block.id)}"]`) as HTMLElement | null;
    if (el) {
        const cs = win.getComputedStyle(el);
        const next: Record<string, string> = {};
        for (const list of Object.values(COMPUTED_STYLE_CATEGORIES)) {
            for (const prop of list) {
                next[prop] = cs.getPropertyValue(prop).trim();
            }
        }
        computedMap.value = next;
    } else {
        computedMap.value = {};
    }

    // Read :root --cms-* custom properties
    const rootStyle = win.getComputedStyle(doc.documentElement);
    const vars: Record<string, string> = {};
    const styleEls = Array.from(doc.querySelectorAll('style'));
    const collectedCss: string[] = [];
    for (const styleEl of styleEls) {
        const txt = styleEl.textContent ?? '';
        if (txt.includes('--cms-') || txt.includes(props.block.id) || txt.includes('@keyframes')) {
            collectedCss.push(txt.trim());
        }
        const varMatches = txt.match(/--cms-[a-zA-Z0-9_-]+/g);
        if (varMatches) {
            for (const v of varMatches) {
                if (!vars[v]) {
                    const resolved = rootStyle.getPropertyValue(v).trim();
                    if (resolved) vars[v] = resolved;
                }
            }
        }
    }
    cssVarsMap.value = vars;
    compiledCss.value = collectedCss.join('\n\n');
}

function scheduleInspection(): void {
    if (debounceTimer !== null) window.clearTimeout(debounceTimer);
    debounceTimer = window.setTimeout(readIframeInspection, 80);
}

watch(
    () => [props.block.id, props.block.data?.style, props.breakpoint, props.styleState, props.canvasFrame],
    () => scheduleInspection(),
    { deep: true, immediate: true },
);

onBeforeUnmount(() => {
    if (debounceTimer !== null) window.clearTimeout(debounceTimer);
});

const filteredCategories = computed(() => {
    const q = search.value.trim().toLowerCase();
    const out: Array<{ name: string; rows: Array<{ prop: string; value: string }> }> = [];
    for (const [name, list] of Object.entries(COMPUTED_STYLE_CATEGORIES)) {
        const rows = list
            .map((prop) => ({ prop, value: computedMap.value[prop] ?? '' }))
            .filter((r) => r.value !== '' && (!q || r.prop.includes(q) || r.value.toLowerCase().includes(q) || name.toLowerCase().includes(q)));
        if (rows.length > 0) out.push({ name, rows });
    }
    return out;
});

const cascadeEntries = computed<CascadeEntry[]>(() =>
    buildCascadeEntries(props.block, props.breakpoint, props.styleState, computedMap.value, cssVarsMap.value),
);

const responsiveRows = computed(() =>
    compareBreakpointStyles((props.block.data?.style ?? {}) as Record<string, any>, props.styleState),
);

async function copyDeclaration(prop: string, value: string): Promise<void> {
    try {
        await navigator.clipboard.writeText(`${prop}: ${value};`);
        copiedProp.value = prop;
        setTimeout(() => (copiedProp.value = null), 1200);
    } catch {
        // Ignore clipboard denial
    }
}
</script>

<template>
    <div data-css-inspector="true" class="space-y-2.5 text-[11px]">
        <!-- Sub-tabs -->
        <div class="grid grid-cols-4 gap-1 rounded-lg bg-gray-100 p-0.5 dark:bg-gray-900">
            <button
                v-for="tab in [
                    { id: 'computed', label: 'Computed' },
                    { id: 'cascade', label: 'Cascade' },
                    { id: 'responsive', label: 'Responsive' },
                    { id: 'generated', label: 'CSS' },
                ] as const"
                :key="tab.id"
                type="button"
                :data-css-tab="tab.id"
                @click="activeSubTab = tab.id"
                class="rounded-md px-1.5 py-1 text-[10px] font-semibold transition"
                :class="activeSubTab === tab.id
                    ? 'bg-white text-primary-600 shadow-sm dark:bg-gray-800 dark:text-primary-400'
                    : 'text-gray-600 hover:text-gray-900 dark:text-gray-400'"
            >
                {{ tab.label }}
            </button>
        </div>

        <!-- 1. Computed Styles -->
        <div v-if="activeSubTab === 'computed'" data-computed-styles-panel="true" class="space-y-2">
            <div class="flex items-center gap-1.5">
                <input
                    v-model="search"
                    type="search"
                    placeholder="Filter computed properties..."
                    data-computed-search="true"
                    class="flex-1 rounded border border-gray-300 bg-white px-2 py-1 text-[10px] dark:border-gray-700 dark:bg-gray-900"
                />
                <button
                    type="button"
                    @click="readIframeInspection"
                    class="rounded border border-gray-300 px-2 py-1 text-[10px] font-medium hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800"
                    title="Refresh computed styles from canvas iframe"
                >
                    Refresh
                </button>
            </div>

            <div class="max-h-72 space-y-2 overflow-y-auto pr-0.5">
                <div
                    v-for="cat in filteredCategories"
                    :key="cat.name"
                    class="rounded-lg border border-gray-200 p-2 dark:border-gray-700"
                >
                    <div class="mb-1 text-[10px] font-semibold uppercase tracking-wider text-gray-500">
                        {{ cat.name }}
                    </div>
                    <div class="space-y-0.5">
                        <div
                            v-for="row in cat.rows"
                            :key="row.prop"
                            class="group flex items-center justify-between gap-2 rounded px-1 py-0.5 hover:bg-gray-50 dark:hover:bg-gray-800/60"
                        >
                            <span class="font-mono text-[10px] text-primary-700 dark:text-primary-400">{{ row.prop }}</span>
                            <div class="flex min-w-0 items-center gap-1">
                                <span class="truncate font-mono text-[10px] text-gray-700 dark:text-gray-200" :title="row.value">
                                    {{ row.value }}
                                </span>
                                <button
                                    type="button"
                                    @click="copyDeclaration(row.prop, row.value)"
                                    class="opacity-0 transition group-hover:opacity-100 text-[9px] text-gray-400 hover:text-primary-600"
                                >
                                    {{ copiedProp === row.prop ? '✓' : 'Copy' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Cascade & Source Attribution -->
        <div v-else-if="activeSubTab === 'cascade'" data-cascade-panel="true" class="space-y-1.5">
            <p v-if="cascadeEntries.length === 0" class="rounded-lg border border-dashed border-gray-300 p-3 text-center text-[10px] text-gray-500 dark:border-gray-700">
                No explicit block style declarations on {{ breakpoint }} ({{ styleState }}).
            </p>
            <div
                v-for="(entry, idx) in cascadeEntries"
                :key="`${entry.cssProperty}-${entry.breakpoint}-${entry.styleState}-${idx}`"
                class="rounded-lg border border-gray-200 p-2 dark:border-gray-700"
                :class="entry.overridden ? 'opacity-60' : ''"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-[10px] font-semibold" :class="entry.overridden ? 'line-through text-gray-500' : 'text-gray-900 dark:text-gray-100'">
                        {{ entry.cssProperty }}: {{ entry.resolvedValue }}
                    </span>
                    <span class="rounded bg-gray-100 px-1.5 py-0.5 text-[9px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                        {{ entry.origin }}
                    </span>
                </div>
                <div class="mt-1 flex flex-wrap items-center justify-between gap-1 text-[9px] text-gray-500">
                    <span class="truncate font-mono">{{ entry.selector }} [{{ entry.specificity.join(',') }}]</span>
                    <span v-if="entry.verifiedByBrowser" class="text-emerald-600 dark:text-emerald-400">
                        Computed: {{ entry.computedValue }}
                    </span>
                </div>
            </div>
        </div>

        <!-- 3. Responsive Comparison -->
        <div v-else-if="activeSubTab === 'responsive'" data-css-responsive-panel="true" class="space-y-1.5">
            <p v-if="responsiveRows.length === 0" class="rounded-lg border border-dashed border-gray-300 p-3 text-center text-[10px] text-gray-500 dark:border-gray-700">
                No responsive overrides defined for this block.
            </p>
            <div v-else class="rounded-lg border border-gray-200 p-2 dark:border-gray-700">
                <div class="mb-1 grid grid-cols-[1.2fr_1fr_1fr_1fr] gap-1 text-[9px] font-semibold uppercase text-gray-400">
                    <span>Property</span><span>Base</span><span>Tablet</span><span>Mobile</span>
                </div>
                <div
                    v-for="row in responsiveRows"
                    :key="row.prop"
                    class="grid grid-cols-[1.2fr_1fr_1fr_1fr] gap-1 border-t border-gray-100 py-1 font-mono text-[9px] dark:border-gray-800"
                >
                    <span class="truncate text-gray-600 dark:text-gray-300">{{ row.prop }}</span>
                    <span class="truncate" :class="row.base.source === 'own' ? 'font-semibold text-gray-900 dark:text-white' : 'text-gray-400'">{{ row.base.value || '—' }}</span>
                    <span class="truncate" :class="row.tablet.source === 'own' ? 'font-semibold text-primary-600' : 'text-gray-400'">{{ row.tablet.value || '—' }}</span>
                    <span class="truncate" :class="row.mobile.source === 'own' ? 'font-semibold text-amber-600' : 'text-gray-400'">{{ row.mobile.value || '—' }}</span>
                </div>
            </div>
        </div>

        <!-- 4. Generated CSS -->
        <GeneratedCssPanel v-else :css-text="compiledCss" :block-id="block.id" />
    </div>
</template>
