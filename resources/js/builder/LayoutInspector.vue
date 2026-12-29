<script setup lang="ts">
import { computed, ref } from 'vue';
import type { BlockNode, Breakpoint, StyleState } from './types';
import { resolveStyleValue } from './responsiveStyle';
import { analyzeBlockLayout, analyzePageLayout } from './layoutDiagnostics';
import { adjustRepeatTrackCount } from './gridHelpers';
import StyleGridTrackEditor from './StyleGridTrackEditor.vue';
import {
    extractRotationFromTransform,
    mergeRotationIntoTransform,
    TRANSFORM_ORIGIN_PRESETS,
} from './rotationEngine';

const props = defineProps<{
    styleObj: Record<string, any>;
    breakpoint: Breakpoint;
    styleState: StyleState;
    readOnly: boolean;
    allBlocks?: BlockNode[];
    childCount?: number;
}>();

const emit = defineEmits<{
    (e: 'updateStyle', prop: string, value: string): void;
    (e: 'updateStylesBatch', entries: Record<string, string>): void;
    (e: 'applyColumnProportions', ratios: number[]): void;
    (e: 'resetBreakpoint'): void;
    (e: 'selectBlock', blockId: string): void;
}>();

const openSections = ref({
    display: true,
    direction: true,
    structure: true,
    spacing: true,
    positioning: false,
    rotation: true,
    container: false,
    diagnostics: true,
});

const activePosition = computed(() => res('position').value || 'static');
const activeRotation = computed(() => extractRotationFromTransform(res('transform').value));
const activeTransformOrigin = computed(() => res('transform_origin').value || 'center');
const rotationPresets = [0, 15, 30, 45, 90, 180, 270] as const;

function setRotation(deg: number): void {
    if (props.readOnly || !Number.isFinite(deg)) return;
    const nextTransform = mergeRotationIntoTransform(res('transform').value, deg);
    emit('updateStyle', 'transform', nextTransform);
}

const diagnostics = computed(() => analyzeBlockLayout(props.styleObj, props.breakpoint, props.styleState));
const pageDiagnostics = computed(() => (props.allBlocks ? analyzePageLayout(props.allBlocks, props.breakpoint, props.styleState) : []));
const diagFilter = ref<'all' | 'layout' | 'accessibility' | 'consistency'>('all');
const filteredPageDiagnostics = computed(() =>
    diagFilter.value === 'all'
        ? pageDiagnostics.value
        : pageDiagnostics.value.filter((d) => d.category === diagFilter.value),
);

const gridTrackTokens = computed<string[]>(() => {
    const raw = res('grid_columns').value.trim();
    if (!raw) return ['1fr', '1fr'];
    const rep = raw.match(/^repeat\(\s*(\d+)\s*,\s*(.+)\)$/i);
    if (rep) {
        const n = Math.max(1, Math.min(6, Number(rep[1])));
        return Array.from({ length: n }, () => rep[2].trim());
    }
    return raw.split(/\s+(?![^(]*\))/).filter(Boolean).slice(0, 6);
});

function cycleGridTrack(index: number): void {
    if (props.readOnly) return;
    const cycle = ['1fr', '2fr', 'auto', 'minmax(0, 1fr)'];
    const next = [...gridTrackTokens.value];
    const curIdx = cycle.indexOf(next[index] ?? '1fr');
    next[index] = cycle[(curIdx + 1) % cycle.length];
    emit('updateStyle', 'grid_columns', next.join(' '));
}

function res(prop: string) {
    return resolveStyleValue(props.styleObj, prop, props.breakpoint, props.styleState);
}

const activeDisplay = computed(() => res('display').value || 'block');
const isFlex = computed(() => activeDisplay.value === 'flex' || activeDisplay.value === 'inline-flex');
const isGrid = computed(() => activeDisplay.value === 'grid' || activeDisplay.value === 'inline-grid');

const displayOptions = [
    { value: 'block', label: 'Block', icon: '▭' },
    { value: 'inline-block', label: 'Inline', icon: '▯' },
    { value: 'flex', label: 'Flex', icon: '⫼' },
    { value: 'grid', label: 'Grid', icon: '⊞' },
    { value: 'none', label: 'None', icon: '⊘' },
] as const;

const presets: { label: string; styles: Record<string, string> }[] = [
    { label: 'H-Stack', styles: { display: 'flex', flex_direction: 'row', gap: '16px', align_items: 'center' } },
    { label: 'V-Stack', styles: { display: 'flex', flex_direction: 'column', gap: '16px', align_items: 'stretch' } },
    { label: 'Center', styles: { display: 'flex', flex_direction: 'column', justify_content: 'center', align_items: 'center', gap: '12px' } },
    { label: 'Between', styles: { display: 'flex', flex_direction: 'row', justify_content: 'space-between', align_items: 'center', gap: '16px' } },
    { label: '2-Col', styles: { display: 'grid', grid_columns: 'repeat(2, minmax(0, 1fr))', gap: '16px' } },
    { label: '3-Col', styles: { display: 'grid', grid_columns: 'repeat(3, minmax(0, 1fr))', gap: '16px' } },
    { label: 'Sidebar', styles: { display: 'grid', grid_columns: '280px minmax(0, 1fr)', gap: '24px' } },
    { label: 'Cards', styles: { display: 'grid', grid_columns: 'repeat(auto-fit, minmax(240px, 1fr))', gap: '20px' } },
];

function setDisplay(val: string): void {
    if (props.readOnly) return;
    if (val === 'flex' && !isFlex.value) {
        emit('updateStylesBatch', { display: 'flex', flex_direction: res('flex_direction').value || 'row', gap: res('gap').value || '16px' });
    } else if (val === 'grid' && !isGrid.value) {
        emit('updateStylesBatch', { display: 'grid', grid_columns: res('grid_columns').value || 'repeat(2, minmax(0, 1fr))', gap: res('gap').value || '16px' });
    } else {
        emit('updateStyle', 'display', val);
    }
}

function adjustGridCols(delta: number): void {
    if (props.readOnly) return;
    emit('updateStyle', 'grid_columns', adjustRepeatTrackCount(res('grid_columns').value, delta, 1, 6, 'minmax(0, 1fr)'));
}

function adjustGridRows(delta: number): void {
    if (props.readOnly) return;
    emit('updateStyle', 'grid_rows', adjustRepeatTrackCount(res('grid_rows').value, delta, 1, 12, 'auto'));
}

function badgeText(prop: string): string {
    const r = res(prop);
    if (r.source === 'own' && props.breakpoint !== 'base') return '●';
    if (r.source === 'inherited') return '↗';
    return '';
}

function canReset(prop: string): boolean {
    return !props.readOnly && props.breakpoint !== 'base' && res(prop).source === 'own';
}
</script>

<template>
    <div class="space-y-2.5 text-[11px]" data-layout-inspector="true">
        <!-- Breakpoint Context Pill -->
        <div class="flex items-center justify-between rounded-md bg-gray-100 px-2 py-1 text-[10px] text-gray-600 dark:bg-gray-800 dark:text-gray-300">
            <span>Breakpoint: <strong class="uppercase">{{ breakpoint === 'base' ? 'Desktop' : breakpoint }}</strong></span>
            <button
                v-if="!readOnly && breakpoint !== 'base' && Object.keys(styleObj?.[breakpoint]?.[styleState] ?? {}).length > 0"
                type="button"
                data-reset-breakpoint="true"
                @click="emit('resetBreakpoint')"
                class="font-semibold text-indigo-600 hover:underline dark:text-indigo-400"
            >
                ↺ Reset All
            </button>
            <span v-else class="text-[9px] text-gray-400">● override &middot; ↗ inherited</span>
        </div>

        <!-- SECTION A: DISPLAY -->
        <div class="rounded-lg border border-gray-200 p-2 dark:border-gray-700">
            <button type="button" @click="openSections.display = !openSections.display" class="flex w-full items-center justify-between font-bold uppercase tracking-wider text-gray-500">
                <span>Display {{ badgeText('display') }}</span>
                <span class="flex items-center gap-1">
                    <span v-if="canReset('display')" @click.stop="emit('updateStyle', 'display', '')" title="Reset to inherited" class="cursor-pointer text-[10px] text-indigo-500 hover:underline">↺</span>
                    <span>{{ openSections.display ? '▾' : '▸' }}</span>
                </span>
            </button>
            <div v-if="openSections.display" class="mt-2" style="display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 4px;">
                <button
                    v-for="opt in displayOptions"
                    :key="opt.value"
                    type="button"
                    :disabled="readOnly"
                    :data-layout-display="opt.value"
                    @click="setDisplay(opt.value)"
                    :class="activeDisplay === opt.value
                        ? 'border-indigo-500 bg-indigo-50 text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-200'
                        : 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300'"
                    class="flex flex-col items-center rounded border py-1 text-[9px] font-semibold"
                >
                    <span class="text-xs leading-none">{{ opt.icon }}</span>
                    <span class="mt-0.5">{{ opt.label }}</span>
                </button>
            </div>
        </div>

        <!-- SECTION B: DIRECTION & ALIGNMENT -->
        <div class="rounded-lg border border-gray-200 p-2 dark:border-gray-700">
            <button type="button" @click="openSections.direction = !openSections.direction" class="flex w-full items-center justify-between font-bold uppercase tracking-wider text-gray-500">
                <span>Direction &amp; Alignment</span>
                <span>{{ openSections.direction ? '▾' : '▸' }}</span>
            </button>
            <div v-if="openSections.direction" class="mt-2 space-y-2">
                <template v-if="isFlex">
                    <div>
                        <div class="mb-1 flex items-center justify-between text-[10px] text-gray-500">
                            <span>Direction {{ badgeText('flex_direction') }}</span>
                            <button v-if="canReset('flex_direction')" type="button" @click="emit('updateStyle', 'flex_direction', '')" class="text-indigo-500 hover:underline">↺ Reset</button>
                        </div>
                        <div class="grid grid-cols-4 gap-1">
                            <button
                                v-for="dir in (['row', 'row-reverse', 'column', 'column-reverse'] as const)"
                                :key="dir"
                                type="button"
                                :disabled="readOnly"
                                :data-flex-dir="dir"
                                @click="emit('updateStyle', 'flex_direction', dir)"
                                :class="res('flex_direction').value === dir ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                                class="rounded py-1 text-[9px] font-semibold"
                            >
                                {{ dir === 'row' ? '→ Row' : dir === 'row-reverse' ? '← Rev' : dir === 'column' ? '↓ Col' : '↑ Rev' }}
                            </button>
                        </div>
                    </div>
                    <div>
                        <div class="mb-1 flex items-center justify-between text-[10px] text-gray-500">
                            <span>Justify {{ badgeText('justify_content') }}</span>
                            <button v-if="canReset('justify_content')" type="button" @click="emit('updateStyle', 'justify_content', '')" class="text-indigo-500 hover:underline">↺ Reset</button>
                        </div>
                        <div class="grid grid-cols-3 gap-1">
                            <button
                                v-for="j in (['flex-start', 'center', 'flex-end', 'space-between', 'space-around', 'space-evenly'] as const)"
                                :key="j"
                                type="button"
                                :disabled="readOnly"
                                @click="emit('updateStyle', 'justify_content', j)"
                                :class="res('justify_content').value === j ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                                class="rounded py-1 text-[9px] font-semibold"
                            >
                                {{ j.replace('flex-', '').replace('space-', '') }}
                            </button>
                        </div>
                    </div>
                    <div>
                        <div class="mb-1 flex items-center justify-between text-[10px] text-gray-500">
                            <span>Align Items {{ badgeText('align_items') }}</span>
                            <button v-if="canReset('align_items')" type="button" @click="emit('updateStyle', 'align_items', '')" class="text-indigo-500 hover:underline">↺ Reset</button>
                        </div>
                        <div class="grid grid-cols-4 gap-1">
                            <button
                                v-for="a in (['flex-start', 'center', 'flex-end', 'stretch'] as const)"
                                :key="a"
                                type="button"
                                :disabled="readOnly"
                                @click="emit('updateStyle', 'align_items', a)"
                                :class="res('align_items').value === a ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                                class="rounded py-1 text-[9px] font-semibold"
                            >
                                {{ a.replace('flex-', '') }}
                            </button>
                        </div>
                    </div>
                </template>
                <template v-else-if="isGrid">
                    <div>
                        <div class="mb-1 flex items-center justify-between text-[10px] text-gray-500">
                            <span>Align Items {{ badgeText('align_items') }}</span>
                            <button v-if="canReset('align_items')" type="button" @click="emit('updateStyle', 'align_items', '')" class="text-indigo-500 hover:underline">↺ Reset</button>
                        </div>
                        <div class="grid grid-cols-4 gap-1">
                            <button
                                v-for="a in (['start', 'center', 'end', 'stretch'] as const)"
                                :key="a"
                                type="button"
                                :disabled="readOnly"
                                @click="emit('updateStyle', 'align_items', a)"
                                :class="res('align_items').value === a ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                                class="rounded py-1 text-[9px] font-semibold capitalize"
                            >
                                {{ a }}
                            </button>
                        </div>
                    </div>
                </template>
                <template v-else>
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] text-gray-500">Max Width</span>
                        <div class="flex gap-1">
                            <button v-for="mw in (['100%', '1200px', '960px', '720px'] as const)" :key="mw" type="button" :disabled="readOnly" @click="emit('updateStyle', 'max_width', mw)" :class="res('max_width').value === mw ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'" class="rounded px-1.5 py-0.5 text-[9px] font-semibold">{{ mw === '100%' ? 'Full' : mw }}</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- SECTION C: STRUCTURE & PRESETS -->
        <div class="rounded-lg border border-gray-200 p-2 dark:border-gray-700">
            <button type="button" @click="openSections.structure = !openSections.structure" class="flex w-full items-center justify-between font-bold uppercase tracking-wider text-gray-500">
                <span>Structure &amp; Presets</span>
                <span>{{ openSections.structure ? '▾' : '▸' }}</span>
            </button>
            <div v-if="openSections.structure" class="mt-2 space-y-2">
                <div v-if="isGrid" class="space-y-1.5">
                    <StyleGridTrackEditor
                        :grid-columns="res('grid_columns').value"
                        :grid-rows="res('grid_rows').value"
                        :grid-auto-flow="res('grid_auto_flow').value"
                        :grid-auto-columns="res('grid_auto_columns').value"
                        :grid-auto-rows="res('grid_auto_rows').value"
                        :grid-template-areas="res('grid_template_areas').value"
                        :justify-items="res('justify_items').value"
                        :place-items="res('place_items').value"
                        :place-content="res('place_content').value"
                        :read-only="readOnly"
                        @update-style="(p, v) => emit('updateStyle', p, v)"
                    />
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] text-gray-500">Tracks {{ badgeText('grid_columns') }}</span>
                        <div class="flex items-center gap-1">
                            <button type="button" :disabled="readOnly" @click="adjustGridCols(-1)" class="rounded border border-gray-300 px-1.5 py-0.5 text-[10px] font-bold dark:border-gray-600">-</button>
                            <button type="button" :disabled="readOnly" @click="adjustGridCols(1)" class="rounded border border-gray-300 px-1.5 py-0.5 text-[10px] font-bold dark:border-gray-600">+</button>
                        </div>
                    </div>
                    <!-- Interactive Visual Track Diagram -->
                    <div class="flex gap-1" data-grid-track-diagram="true">
                        <button
                            v-for="(trk, idx) in gridTrackTokens"
                            :key="idx"
                            type="button"
                            :disabled="readOnly"
                            :data-grid-track-idx="idx"
                            @click="cycleGridTrack(idx)"
                            title="Click to cycle track sizing (1fr → 2fr → auto → minmax)"
                            class="min-w-0 flex-1 truncate rounded border border-indigo-300 bg-indigo-50/70 px-1 py-1 text-center font-mono text-[9px] font-semibold text-indigo-700 hover:bg-indigo-100 dark:border-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-200"
                        >
                            {{ trk }}
                        </button>
                    </div>
                    <div class="grid grid-cols-4 gap-1">
                        <button type="button" :disabled="readOnly" @click="emit('updateStyle', 'grid_columns', '3fr 7fr')" class="rounded bg-gray-100 py-0.5 text-[9px] font-semibold dark:bg-gray-800">30/70</button>
                        <button type="button" :disabled="readOnly" @click="emit('updateStyle', 'grid_columns', '4fr 6fr')" class="rounded bg-gray-100 py-0.5 text-[9px] font-semibold dark:bg-gray-800">40/60</button>
                        <button type="button" :disabled="readOnly" @click="emit('updateStyle', 'grid_columns', 'repeat(auto-fit, minmax(min(100%, 240px), 1fr))')" class="rounded bg-gray-100 py-0.5 text-[9px] font-semibold dark:bg-gray-800">Auto-Fit</button>
                        <button type="button" :disabled="readOnly" @click="emit('updateStyle', 'grid_columns', 'max-content 1fr')" class="rounded bg-gray-100 py-0.5 text-[9px] font-semibold dark:bg-gray-800">Content</button>
                    </div>
                    <input
                        type="text"
                        :disabled="readOnly"
                        :value="res('grid_columns').value"
                        placeholder="repeat(2, minmax(0, 1fr))"
                        @change="emit('updateStyle', 'grid_columns', ($event.target as HTMLInputElement).value)"
                        class="w-full rounded border border-gray-300 px-2 py-1 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800"
                    />
                    <div class="flex items-center justify-between pt-1">
                        <span class="text-[10px] text-gray-500">Rows {{ badgeText('grid_rows') }}</span>
                        <div class="flex items-center gap-1">
                            <button type="button" :disabled="readOnly" data-grid-rows-dec="true" @click="adjustGridRows(-1)" class="rounded border border-gray-300 px-1.5 py-0.5 text-[10px] font-bold dark:border-gray-600">-</button>
                            <button type="button" :disabled="readOnly" data-grid-rows-inc="true" @click="adjustGridRows(1)" class="rounded border border-gray-300 px-1.5 py-0.5 text-[10px] font-bold dark:border-gray-600">+</button>
                        </div>
                    </div>
                    <input
                        type="text"
                        :disabled="readOnly"
                        :value="res('grid_rows').value"
                        placeholder="repeat(2, auto)"
                        @change="emit('updateStyle', 'grid_rows', ($event.target as HTMLInputElement).value)"
                        class="w-full rounded border border-gray-300 px-2 py-1 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800"
                    />
                    <div class="grid grid-cols-2 gap-1.5">
                        <div>
                            <label class="mb-0.5 block text-[9px] text-gray-500">Col Gap</label>
                            <input type="text" :disabled="readOnly" :value="res('column_gap').value" placeholder="16px" @change="emit('updateStyle', 'column_gap', ($event.target as HTMLInputElement).value)" class="w-full rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                        </div>
                        <div>
                            <label class="mb-0.5 block text-[9px] text-gray-500">Row Gap</label>
                            <input type="text" :disabled="readOnly" :value="res('row_gap').value" placeholder="16px" @change="emit('updateStyle', 'row_gap', ($event.target as HTMLInputElement).value)" class="w-full rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                        </div>
                    </div>
                </div>
                <div v-if="isFlex && (childCount ?? 0) >= 2" class="space-y-1" data-column-proportions="true">
                    <span class="block text-[10px] text-gray-500">Column Proportions</span>
                    <div class="grid grid-cols-3 gap-1">
                        <button
                            v-for="ratio in ([
                                { label: '20/80', vals: [20, 80] },
                                { label: '30/70', vals: [30, 70] },
                                { label: '40/60', vals: [40, 60] },
                                { label: '50/50', vals: [50, 50] },
                                { label: '60/40', vals: [60, 40] },
                                { label: '70/30', vals: [70, 30] },
                            ] as const)"
                            :key="ratio.label"
                            type="button"
                            :disabled="readOnly"
                            :data-col-ratio="ratio.label"
                            @click="emit('applyColumnProportions', [...ratio.vals])"
                            class="rounded border border-gray-200 bg-gray-50 py-0.5 text-[9px] font-semibold text-gray-700 hover:border-indigo-400 hover:bg-indigo-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                        >
                            {{ ratio.label }}
                        </button>
                    </div>
                </div>
                <div class="space-y-1" data-grid-item-span="true">
                    <span class="block text-[10px] text-gray-500">Grid Item Span {{ badgeText('grid_column') }}</span>
                    <div class="grid grid-cols-4 gap-1">
                        <button
                            v-for="sp in ([
                                { label: 'Auto', val: 'auto' },
                                { label: 'Span 2', val: 'span 2' },
                                { label: 'Span 3', val: 'span 3' },
                                { label: 'Full', val: '1 / -1' },
                            ] as const)"
                            :key="sp.val"
                            type="button"
                            :disabled="readOnly"
                            :data-grid-span="sp.val"
                            @click="emit('updateStyle', 'grid_column', sp.val)"
                            :class="res('grid_column').value === sp.val ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                            class="rounded py-0.5 text-[9px] font-semibold"
                        >
                            {{ sp.label }}
                        </button>
                    </div>
                    <span class="block text-[10px] text-gray-500">Grid Row Span {{ badgeText('grid_row') }}</span>
                    <div class="grid grid-cols-4 gap-1">
                        <button
                            v-for="rsp in ([
                                { label: 'Auto', val: 'auto' },
                                { label: 'Row 2', val: 'span 2' },
                                { label: 'Row 3', val: 'span 3' },
                                { label: 'Full', val: '1 / -1' },
                            ] as const)"
                            :key="rsp.val"
                            type="button"
                            :disabled="readOnly"
                            :data-grid-row-span="rsp.val"
                            @click="emit('updateStyle', 'grid_row', rsp.val)"
                            :class="res('grid_row').value === rsp.val ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                            class="rounded py-0.5 text-[9px] font-semibold"
                        >
                            {{ rsp.label }}
                        </button>
                    </div>
                </div>
                <div class="grid grid-cols-4 gap-1">
                    <button
                        v-for="p in presets"
                        :key="p.label"
                        type="button"
                        :disabled="readOnly"
                        @click="emit('updateStylesBatch', p.styles)"
                        class="rounded border border-gray-200 px-1 py-1 text-[9px] font-semibold text-gray-700 hover:border-indigo-400 hover:bg-indigo-50/50 dark:border-gray-700 dark:text-gray-200"
                    >
                        {{ p.label }}
                    </button>
                </div>
            </div>
        </div>

        <!-- SECTION D: SPACING -->
        <div class="rounded-lg border border-gray-200 p-2 dark:border-gray-700">
            <button type="button" @click="openSections.spacing = !openSections.spacing" class="flex w-full items-center justify-between font-bold uppercase tracking-wider text-gray-500">
                <span>Spacing</span>
                <span>{{ openSections.spacing ? '▾' : '▸' }}</span>
            </button>
            <div v-if="openSections.spacing" class="mt-2 space-y-2">
                <div v-if="isFlex || isGrid" class="flex items-center justify-between gap-2">
                    <label class="text-[10px] text-gray-500">Gap {{ badgeText('gap') }}</label>
                    <input
                        type="text"
                        :disabled="readOnly"
                        :value="res('gap').value"
                        placeholder="16px"
                        @change="emit('updateStyle', 'gap', ($event.target as HTMLInputElement).value)"
                        class="w-24 rounded border border-gray-300 px-2 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800"
                    />
                </div>
                <div class="grid grid-cols-2 gap-1.5">
                    <div>
                        <label class="mb-0.5 block text-[9px] font-semibold text-emerald-600">Padding Top {{ badgeText('padding_top') }}</label>
                        <input type="text" :disabled="readOnly" :value="res('padding_top').value" placeholder="0px" @change="emit('updateStyle', 'padding_top', ($event.target as HTMLInputElement).value)" class="w-full rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                    </div>
                    <div>
                        <label class="mb-0.5 block text-[9px] font-semibold text-emerald-600">Padding Bottom {{ badgeText('padding_bottom') }}</label>
                        <input type="text" :disabled="readOnly" :value="res('padding_bottom').value" placeholder="0px" @change="emit('updateStyle', 'padding_bottom', ($event.target as HTMLInputElement).value)" class="w-full rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                    </div>
                    <div>
                        <label class="mb-0.5 block text-[9px] font-semibold text-orange-600">Margin Top {{ badgeText('margin_top') }}</label>
                        <input type="text" :disabled="readOnly" :value="res('margin_top').value" placeholder="0px" @change="emit('updateStyle', 'margin_top', ($event.target as HTMLInputElement).value)" class="w-full rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                    </div>
                    <div>
                        <label class="mb-0.5 block text-[9px] font-semibold text-orange-600">Margin Bottom {{ badgeText('margin_bottom') }}</label>
                        <input type="text" :disabled="readOnly" :value="res('margin_bottom').value" placeholder="0px" @change="emit('updateStyle', 'margin_bottom', ($event.target as HTMLInputElement).value)" class="w-full rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION E: POSITIONING -->
        <div class="rounded-lg border border-gray-200 p-2 dark:border-gray-700" data-positioning-section="true">
            <button type="button" @click="openSections.positioning = !openSections.positioning" class="flex w-full items-center justify-between font-bold uppercase tracking-wider text-gray-500">
                <span>Positioning {{ badgeText('position') }}</span>
                <span class="flex items-center gap-1">
                    <span v-if="canReset('position')" @click.stop="emit('updateStyle', 'position', '')" title="Reset to inherited" class="cursor-pointer text-[10px] text-indigo-500 hover:underline">↺</span>
                    <span>{{ openSections.positioning ? '▾' : '▸' }}</span>
                </span>
            </button>
            <div v-if="openSections.positioning" class="mt-2 space-y-2">
                <div style="display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 4px;">
                    <button
                        v-for="pos in (['static', 'relative', 'absolute', 'sticky', 'fixed'] as const)"
                        :key="pos"
                        type="button"
                        :disabled="readOnly"
                        :data-position-mode="pos"
                        @click="emit('updateStyle', 'position', pos)"
                        :class="activePosition === pos ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                        class="rounded py-1 text-[8px] font-semibold capitalize"
                    >
                        {{ pos }}
                    </button>
                </div>
                <div v-if="activePosition !== 'static'" class="grid grid-cols-2 gap-1.5">
                    <div>
                        <label class="mb-0.5 block text-[9px] text-gray-500">Top {{ badgeText('top') }}</label>
                        <input type="text" :disabled="readOnly" :value="res('top').value" placeholder="auto" @change="emit('updateStyle', 'top', ($event.target as HTMLInputElement).value)" class="w-full rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                    </div>
                    <div>
                        <label class="mb-0.5 block text-[9px] text-gray-500">Right {{ badgeText('right') }}</label>
                        <input type="text" :disabled="readOnly" :value="res('right').value" placeholder="auto" @change="emit('updateStyle', 'right', ($event.target as HTMLInputElement).value)" class="w-full rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                    </div>
                    <div>
                        <label class="mb-0.5 block text-[9px] text-gray-500">Bottom {{ badgeText('bottom') }}</label>
                        <input type="text" :disabled="readOnly" :value="res('bottom').value" placeholder="auto" @change="emit('updateStyle', 'bottom', ($event.target as HTMLInputElement).value)" class="w-full rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                    </div>
                    <div>
                        <label class="mb-0.5 block text-[9px] text-gray-500">Left {{ badgeText('left') }}</label>
                        <input type="text" :disabled="readOnly" :value="res('left').value" placeholder="auto" @change="emit('updateStyle', 'left', ($event.target as HTMLInputElement).value)" class="w-full rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                    </div>
                    <div class="col-span-2 flex items-center justify-between gap-2">
                        <label class="text-[9px] text-gray-500">Z-Index {{ badgeText('z_index') }}</label>
                        <input type="number" :disabled="readOnly" :value="res('z_index').value" placeholder="0" @change="emit('updateStyle', 'z_index', ($event.target as HTMLInputElement).value)" class="w-24 rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION F: CONTAINER QUERIES -->
        <div class="rounded-lg border border-gray-200 p-2 dark:border-gray-700">
            <button type="button" @click="openSections.container = !openSections.container" class="flex w-full items-center justify-between font-bold uppercase tracking-wider text-gray-500">
                <span>Container Query {{ badgeText('container_type') }}</span>
                <span>{{ openSections.container ? '▾' : '▸' }}</span>
            </button>
            <div v-if="openSections.container" class="mt-2 space-y-1.5">
                <div class="grid grid-cols-3 gap-1">
                    <button
                        v-for="ct in (['normal', 'inline-size', 'size'] as const)"
                        :key="ct"
                        type="button"
                        :disabled="readOnly"
                        :data-container-type="ct"
                        @click="emit('updateStyle', 'container_type', ct)"
                        :class="res('container_type').value === ct ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                        class="rounded py-1 text-[9px] font-semibold"
                    >
                        {{ ct }}
                    </button>
                </div>
                <input
                    type="text"
                    :disabled="readOnly"
                    :value="res('container_name').value"
                    placeholder="Container name (e.g. card)"
                    @change="emit('updateStyle', 'container_name', ($event.target as HTMLInputElement).value.trim().toLowerCase())"
                    class="w-full rounded border border-gray-300 px-2 py-1 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800"
                />
            </div>
        </div>

        <!-- SECTION E2: ROTATION -->
        <div class="rounded-lg border border-gray-200 p-2 dark:border-gray-700" data-rotation-section="true">
            <button type="button" @click="openSections.rotation = !openSections.rotation" class="flex w-full items-center justify-between font-bold uppercase tracking-wider text-gray-500">
                <span>Rotation ({{ activeRotation }}°)</span>
                <span>{{ openSections.rotation ? '▾' : '▸' }}</span>
            </button>
            <div v-if="openSections.rotation" class="mt-2 space-y-2">
                <div class="flex items-center gap-1.5">
                    <input
                        type="range"
                        min="-180"
                        max="360"
                        step="1"
                        :disabled="readOnly"
                        :value="activeRotation"
                        data-rotation-slider="true"
                        aria-label="Rotation angle slider"
                        @input="setRotation(Number(($event.target as HTMLInputElement).value))"
                        class="h-1.5 flex-1 cursor-pointer accent-indigo-600"
                    />
                    <input
                        type="number"
                        min="-360"
                        max="360"
                        step="1"
                        :disabled="readOnly"
                        :value="activeRotation"
                        data-rotation-input="true"
                        aria-label="Rotation angle in degrees"
                        @change="setRotation(Number(($event.target as HTMLInputElement).value))"
                        class="w-16 rounded border border-gray-300 px-1.5 py-0.5 text-right font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800"
                    />
                    <button
                        type="button"
                        :disabled="readOnly"
                        data-rotation-reset="true"
                        title="Reset rotation to 0°"
                        @click="setRotation(0)"
                        class="rounded bg-gray-100 px-1.5 py-0.5 text-[9px] font-semibold text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300"
                    >
                        Reset
                    </button>
                </div>
                <div class="grid grid-cols-7 gap-1">
                    <button
                        v-for="ang in rotationPresets"
                        :key="ang"
                        type="button"
                        :disabled="readOnly"
                        :data-rotation-preset="ang"
                        @click="setRotation(ang)"
                        :class="activeRotation === ang ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                        class="rounded py-0.5 text-[9px] font-semibold"
                    >
                        {{ ang }}°
                    </button>
                </div>
                <div class="flex items-center gap-1.5">
                    <label class="text-[9px] font-semibold text-gray-500">Origin</label>
                    <select
                        :disabled="readOnly"
                        :value="activeTransformOrigin"
                        data-transform-origin-select="true"
                        aria-label="Transform origin"
                        @change="emit('updateStyle', 'transform_origin', ($event.target as HTMLSelectElement).value)"
                        class="flex-1 rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800"
                    >
                        <option v-for="o in TRANSFORM_ORIGIN_PRESETS" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-1 border-t border-gray-200 pt-1.5 dark:border-gray-700" data-precision-geometry="true">
                    <label class="flex items-center gap-1 text-[9px] text-gray-500">
                        <span class="w-5 font-bold">X</span>
                        <input type="text" :disabled="readOnly" :value="res('left').value" placeholder="0px" data-precision-x="true" @change="emit('updateStyle', 'left', ($event.target as HTMLInputElement).value.trim())" class="w-full rounded border border-gray-300 px-1 py-0.5 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                    </label>
                    <label class="flex items-center gap-1 text-[9px] text-gray-500">
                        <span class="w-5 font-bold">Y</span>
                        <input type="text" :disabled="readOnly" :value="res('top').value" placeholder="0px" data-precision-y="true" @change="emit('updateStyle', 'top', ($event.target as HTMLInputElement).value.trim())" class="w-full rounded border border-gray-300 px-1 py-0.5 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                    </label>
                    <label class="flex items-center gap-1 text-[9px] text-gray-500">
                        <span class="w-5 font-bold">W</span>
                        <input type="text" :disabled="readOnly" :value="res('width').value" placeholder="auto" data-precision-w="true" @change="emit('updateStyle', 'width', ($event.target as HTMLInputElement).value.trim())" class="w-full rounded border border-gray-300 px-1 py-0.5 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                    </label>
                    <label class="flex items-center gap-1 text-[9px] text-gray-500">
                        <span class="w-5 font-bold">H</span>
                        <input type="text" :disabled="readOnly" :value="res('height').value" placeholder="auto" data-precision-h="true" @change="emit('updateStyle', 'height', ($event.target as HTMLInputElement).value.trim())" class="w-full rounded border border-gray-300 px-1 py-0.5 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                    </label>
                    <label class="flex items-center gap-1 text-[9px] text-gray-500">
                        <span class="w-7 font-bold">Gap</span>
                        <input type="text" :disabled="readOnly" :value="res('gap').value" placeholder="0px" data-precision-gap="true" @change="emit('updateStyle', 'gap', ($event.target as HTMLInputElement).value.trim())" class="w-full rounded border border-gray-300 px-1 py-0.5 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                    </label>
                    <label class="flex items-center gap-1 text-[9px] text-gray-500">
                        <span class="w-7 font-bold">Rot</span>
                        <input type="text" readonly :value="activeRotation + '°'" data-precision-rot="true" class="w-full rounded border border-gray-200 bg-gray-50 px-1 py-0.5 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800/60" />
                    </label>
                </div>
            </div>
        </div>

        <!-- SECTION F: LAYOUT HEALTH DIAGNOSTICS -->
        <div class="rounded-lg border border-gray-200 p-2 dark:border-gray-700" data-layout-diagnostics="true">
            <button type="button" @click="openSections.diagnostics = !openSections.diagnostics" class="flex w-full items-center justify-between font-bold uppercase tracking-wider text-gray-500">
                <span>Layout Health ({{ diagnostics.length }})</span>
                <span>{{ openSections.diagnostics ? '▾' : '▸' }}</span>
            </button>
            <div v-if="openSections.diagnostics" class="mt-2 space-y-1.5">
                <p v-if="diagnostics.length === 0" class="text-[10px] font-medium text-emerald-600 dark:text-emerald-400">
                    ✓ No layout issues detected.
                </p>
                <div
                    v-for="d in diagnostics"
                    :key="d.id"
                    :data-diagnostic-id="d.id"
                    class="rounded border border-amber-200 bg-amber-50/70 p-1.5 text-[10px] dark:border-amber-800 dark:bg-amber-950/30"
                >
                    <div class="font-semibold text-amber-800 dark:text-amber-200">{{ d.title }}</div>
                    <p class="mt-0.5 text-[9px] text-amber-700/90 dark:text-amber-300/80">{{ d.detail }}</p>
                    <button
                        v-if="!readOnly && d.fixStyles"
                        type="button"
                        :data-diagnostic-fix="d.id"
                        @click="emit('updateStylesBatch', d.fixStyles)"
                        class="mt-1 rounded bg-indigo-600 px-2 py-0.5 text-[9px] font-semibold text-white hover:bg-indigo-500"
                    >
                        {{ d.fixLabel ?? 'Fix' }}
                    </button>
                </div>
                <div v-if="pageDiagnostics.length > 0" class="border-t border-gray-200 pt-1.5 dark:border-gray-700" data-page-diagnostics="true">
                    <div class="mb-1 flex items-center justify-between gap-1">
                        <span class="text-[9px] font-bold uppercase text-gray-400">Page-Wide ({{ filteredPageDiagnostics.length }})</span>
                        <div class="flex gap-0.5">
                            <button
                                v-for="cat in (['all', 'accessibility', 'consistency', 'layout'] as const)"
                                :key="cat"
                                type="button"
                                @click="diagFilter = cat"
                                :class="diagFilter === cat ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-500 dark:bg-gray-800'"
                                class="rounded px-1 py-0.5 text-[8px] font-semibold uppercase"
                            >
                                {{ cat === 'accessibility' ? 'A11y' : cat === 'consistency' ? 'Design' : cat }}
                            </button>
                        </div>
                    </div>
                    <button
                        v-for="pd in filteredPageDiagnostics.slice(0, 6)"
                        :key="pd.blockId + ':' + pd.id"
                        type="button"
                        :data-page-diag-id="pd.id"
                        @click="emit('selectBlock', pd.blockId)"
                        class="mb-1 flex w-full items-center justify-between rounded px-1.5 py-1 text-left text-[9px] hover:bg-indigo-50 dark:hover:bg-indigo-950/30"
                        :class="pd.severity === 'critical'
                            ? 'bg-red-50 text-red-800 dark:bg-red-950/40 dark:text-red-200'
                            : pd.severity === 'warning'
                                ? 'bg-amber-50 text-amber-800 dark:bg-amber-950/40 dark:text-amber-200'
                                : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-200'"
                    >
                        <span class="truncate font-semibold">{{ pd.blockLabel }}: {{ pd.title }}</span>
                        <span class="ml-1 shrink-0 text-indigo-500">→</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
