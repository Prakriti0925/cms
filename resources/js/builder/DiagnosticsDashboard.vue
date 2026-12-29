<script setup lang="ts">
import { computed, ref } from 'vue';
import type { BlockNode, Breakpoint } from './types';
import { analyzeAccessibilityDocument } from './accessibilityEngine';
import { analyzePerformanceDocument } from './performanceDiagnostics';
import { analyzeDesignQualityDocument } from './designQualityEngine';
import { analyzeResponsiveDocument } from './responsiveDiagnostics';
import { evaluateContrast } from './contrastEngine';

const props = defineProps<{
    blocks: BlockNode[];
    breakpoint: Breakpoint;
    viewportWidth: number;
    canvasFrame: HTMLIFrameElement | null;
}>();

const emit = defineEmits<{
    (e: 'selectBlock', blockId: string): void;
    (e: 'applySafeFix', payload: { blockId: string; prop: string; value: string }): void;
}>();

const activeTab = ref<'accessibility' | 'performance' | 'quality' | 'responsive'>('accessibility');
const search = ref('');
const dismissed = ref<Set<string>>(new Set());
const refreshTick = ref(0);

// Interactive WCAG Contrast Analyzer
const contrastFg = ref('#111827');
const contrastBg = ref('#ffffff');
const contrastResult = computed(() => evaluateContrast(contrastFg.value, contrastBg.value, false));

const a11yIssues = computed(() => {
    void refreshTick.value;
    return analyzeAccessibilityDocument(
        props.blocks,
        props.canvasFrame?.contentDocument ?? null,
        props.canvasFrame?.contentWindow ?? null,
    ).filter((i) => !dismissed.value.has(i.id));
});

const perfIssues = computed(() => {
    void refreshTick.value;
    return analyzePerformanceDocument(props.blocks, props.canvasFrame?.contentDocument ?? null)
        .filter((i) => !dismissed.value.has(i.id));
});

const qualityIssues = computed(() => {
    void refreshTick.value;
    return analyzeDesignQualityDocument(props.blocks)
        .filter((i) => !dismissed.value.has(i.id));
});

const responsiveIssues = computed(() => {
    void refreshTick.value;
    return analyzeResponsiveDocument(props.blocks, props.viewportWidth, props.breakpoint)
        .filter((i) => !dismissed.value.has(i.id));
});

const totalCount = computed(() =>
    a11yIssues.value.length + perfIssues.value.length + qualityIssues.value.length + responsiveIssues.value.length,
);

const activeList = computed(() => {
    const q = search.value.trim().toLowerCase();
    const raw =
        activeTab.value === 'accessibility' ? a11yIssues.value
        : activeTab.value === 'performance' ? perfIssues.value
        : activeTab.value === 'quality' ? qualityIssues.value
        : responsiveIssues.value;
    if (!q) return raw;
    return raw.filter((item) =>
        item.message.toLowerCase().includes(q) || item.recommendation.toLowerCase().includes(q),
    );
});

function dismissIssue(id: string): void {
    const next = new Set(dismissed.value);
    next.add(id);
    dismissed.value = next;
}
</script>

<template>
    <div data-diagnostics-dashboard="true" class="space-y-4 text-xs">
        <!-- Summary & Controls -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    {{ totalCount }} Total Issue(s)
                </span>
                <input
                    v-model="search"
                    type="search"
                    placeholder="Filter diagnostics..."
                    class="rounded-md border border-gray-300 bg-white px-2.5 py-1 text-xs dark:border-gray-700 dark:bg-gray-900"
                />
            </div>
            <button
                type="button"
                data-diagnostics-refresh="true"
                @click="refreshTick++"
                class="rounded-md border border-gray-300 px-2.5 py-1 text-[11px] font-semibold hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800"
            >
                Refresh Audit
            </button>
        </div>

        <!-- Category Tabs -->
        <div class="grid grid-cols-4 gap-1 rounded-lg bg-gray-100 p-1 dark:bg-gray-800">
            <button
                v-for="tab in [
                    { id: 'accessibility', label: `Accessibility (${a11yIssues.length})` },
                    { id: 'performance', label: `Performance (${perfIssues.length})` },
                    { id: 'quality', label: `Visual Quality (${qualityIssues.length})` },
                    { id: 'responsive', label: `Responsive (${responsiveIssues.length})` },
                ] as const"
                :key="tab.id"
                type="button"
                :data-diag-tab="tab.id"
                @click="activeTab = tab.id"
                class="rounded-md px-2 py-1.5 text-[11px] font-semibold transition"
                :class="activeTab === tab.id
                    ? 'bg-white text-primary-600 shadow-sm dark:bg-gray-900 dark:text-primary-400'
                    : 'text-gray-600 hover:text-gray-900 dark:text-gray-300'"
            >
                {{ tab.label }}
            </button>
        </div>

        <!-- WCAG Contrast Quick Checker (on Accessibility tab) -->
        <div
            v-if="activeTab === 'accessibility'"
            data-contrast-checker="true"
            class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-gray-50 p-2.5 dark:border-gray-700 dark:bg-gray-800/60"
        >
            <div class="flex items-center gap-2">
                <span class="text-[11px] font-semibold text-gray-700 dark:text-gray-200">WCAG Contrast:</span>
                <input v-model="contrastFg" type="color" aria-label="Foreground color" class="h-6 w-7 cursor-pointer rounded border" />
                <input v-model="contrastBg" type="color" aria-label="Background color" class="h-6 w-7 cursor-pointer rounded border" />
                <span
                    class="rounded px-2 py-0.5 text-[11px] font-semibold"
                    :style="{ color: contrastFg, backgroundColor: contrastBg }"
                >
                    Aa Sample
                </span>
            </div>
            <div v-if="contrastResult" class="flex items-center gap-2 text-[11px]">
                <span class="font-mono font-bold">{{ contrastResult.ratio }}:1</span>
                <span
                    class="rounded px-1.5 py-0.5 text-[10px] font-semibold"
                    :class="contrastResult.passesAA ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'"
                >
                    {{ contrastResult.passesAA ? 'AA PASS' : 'AA FAIL' }}
                </span>
                <span v-if="contrastResult.suggestedFg" class="text-[10px] text-gray-500">
                    Suggested: <code class="font-mono">{{ contrastResult.suggestedFg }}</code>
                </span>
            </div>
        </div>

        <!-- Issue List -->
        <div class="max-h-80 space-y-2 overflow-y-auto pr-1">
            <p
                v-if="activeList.length === 0"
                class="rounded-lg border border-dashed border-gray-300 p-6 text-center text-gray-500 dark:border-gray-700"
            >
                No issues detected in this category.
            </p>
            <div
                v-for="item in activeList"
                :key="item.id"
                class="rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="space-y-0.5">
                        <div class="flex items-center gap-1.5">
                            <span
                                class="rounded px-1.5 py-0.5 text-[9px] font-bold uppercase"
                                :class="item.severity === 'critical'
                                    ? 'bg-red-100 text-red-700'
                                    : item.severity === 'serious' || item.severity === 'warning'
                                        ? 'bg-amber-100 text-amber-800'
                                        : 'bg-sky-100 text-sky-700'"
                            >
                                {{ item.severity }}
                            </span>
                            <span class="font-semibold text-gray-900 dark:text-gray-100">{{ item.message }}</span>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ item.recommendation }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <button
                            v-if="item.blockId"
                            type="button"
                            @click="emit('selectBlock', item.blockId)"
                            class="rounded border border-gray-300 px-2 py-0.5 text-[10px] font-semibold hover:bg-gray-100 dark:border-gray-600 dark:hover:bg-gray-800"
                        >
                            Jump
                        </button>
                        <button
                            v-if="'safeFix' in item && item.safeFix && item.blockId"
                            type="button"
                            @click="emit('applySafeFix', { blockId: item.blockId, prop: item.safeFix.prop, value: item.safeFix.value })"
                            class="rounded bg-primary-600 px-2 py-0.5 text-[10px] font-semibold text-white hover:bg-primary-500"
                        >
                            {{ item.safeFix.label }}
                        </button>
                        <button
                            type="button"
                            @click="dismissIssue(item.id)"
                            class="rounded px-1.5 py-0.5 text-[10px] text-gray-400 hover:text-gray-700"
                            title="Dismiss issue"
                        >
                            ✕
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
