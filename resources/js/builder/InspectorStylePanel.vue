<script setup lang="ts">
import { computed, ref } from 'vue';
import { ALL_FONT_WEIGHTS, FONT_LIBRARY, isNativeFontWeight, nearestNativeWeight, resolveFontDefinition } from './fonts';
import { CLIENT_FIRST_SUGGESTIONS } from './stylePresets';
import StyleBackgroundEditor from './StyleBackgroundEditor.vue';
import StyleTypographyEditor from './StyleTypographyEditor.vue';
import StyleShadowEditor from './StyleShadowEditor.vue';
import StyleEffectsPanel from './StyleEffectsPanel.vue';
import StyleSpacingBox from './StyleSpacingBox.vue';
import { compareBreakpointStyles } from './responsiveStyle';
import { analyzeResponsiveBlock } from './responsiveDiagnostics';
import type { BlockNode, Breakpoint, StyleState } from './types';

const props = defineProps<{
    block: BlockNode;
    breakpoint: Breakpoint;
    styleState: StyleState;
    brandSwatches: Record<string, string>;
    canManageCustomCode: boolean;
}>();

const emit = defineEmits<{
    (e: 'update:styleState', value: StyleState): void;
    (e: 'updateStyle', prop: string, value: string): void;
    (e: 'updateCustomCss', value: string): void;
    (e: 'attachClass', slug: string): void;
    (e: 'detachClass', slug: string): void;
    (e: 'openDesignSystem'): void;
    (e: 'openDiagnostics'): void;
    (e: 'openStyleLibrary'): void;
    (e: 'copyBreakpoint', fromBp: Breakpoint): void;
}>();

const showBreakpointCompare = ref(false);
const comparisonRows = computed(() => compareBreakpointStyles(styleMap.value, props.styleState));
const responsiveIssues = computed(() => {
    const vpWidth = props.breakpoint === 'mobile' ? 390 : props.breakpoint === 'tablet' ? 768 : 1440;
    return analyzeResponsiveBlock(props.block, vpWidth, props.breakpoint);
});

const newClass = ref('');
const mode = ref<'simple' | 'advanced'>('simple');

const textSizes = [
    { label: 'Small', value: '0.875rem' },
    { label: 'Normal', value: '1rem' },
    { label: 'Large', value: '1.25rem' },
    { label: 'XL', value: '1.5rem' },
];

const paddingSizes = [
    { label: 'Tight', value: '0.75rem 1rem' },
    { label: 'Comfortable', value: '1.5rem 2rem' },
    { label: 'Roomy', value: '2.5rem 3rem' },
];

const marginSizes = [
    { label: 'None', value: '0' },
    { label: 'Small', value: '0.5rem' },
    { label: 'Medium', value: '1.5rem' },
    { label: 'Large', value: '3rem' },
];

const cornerSizes = [
    { label: 'Square', value: '0' },
    { label: 'Soft', value: '0.5rem' },
    { label: 'Rounded', value: '1rem' },
    { label: 'Pill', value: '999px' },
];

const shadows = [
    { label: 'None', value: 'none' },
    { label: 'Subtle', value: 'sm' },
    { label: 'Medium', value: 'md' },
    { label: 'Strong', value: 'lg' },
];

const styleMap = computed<Record<string, any>>(() => (props.block.data?.style ?? {}) as Record<string, any>);

const currentStyles = computed<Record<string, string>>(() => {
    return (styleMap.value?.[props.breakpoint]?.[props.styleState] ?? {}) as Record<string, string>;
});

function hasExplicit(prop: string): boolean {
    const raw = currentStyles.value[prop];
    return raw !== undefined && String(raw).trim() !== '';
}

function inheritedSource(prop: string): { value: string; from: Breakpoint } | null {
    if (hasExplicit(prop)) {
        return null;
    }
    const chain: Breakpoint[] = props.breakpoint === 'mobile'
        ? ['tablet', 'base']
        : props.breakpoint === 'tablet'
            ? ['base']
            : [];

    for (const bp of chain) {
        const candidate = styleMap.value?.[bp]?.[props.styleState]?.[prop];
        if (candidate !== undefined && String(candidate).trim() !== '') {
            return { value: String(candidate), from: bp };
        }
    }

    return null;
}

function val(prop: string): string {
    if (hasExplicit(prop)) {
        return String(currentStyles.value[prop] ?? '');
    }
    return inheritedSource(prop)?.value ?? '';
}

function resetBreakpointStyles(): void {
    for (const key of Object.keys(currentStyles.value)) {
        emit('updateStyle', key, '');
    }
}

const activeOverrideCount = computed(() =>
    Object.values(currentStyles.value).filter((v) => v !== undefined && String(v).trim() !== '').length,
);

function isTokenRef(prop: string): boolean {
    return /^var\(--cms-[a-z0-9-]+\)$/i.test(val(prop).trim());
}

const colorTokens = [
    { label: 'Primary', cssVar: 'var(--cms-color-primary)' },
    { label: 'Secondary', cssVar: 'var(--cms-color-secondary)' },
    { label: 'Accent', cssVar: 'var(--cms-color-accent)' },
    { label: 'Surface', cssVar: 'var(--cms-color-surface)' },
    { label: 'Text', cssVar: 'var(--cms-color-text)' },
];

const spacingTokens = [
    { label: 'XS', cssVar: 'var(--cms-space-xs)' },
    { label: 'SM', cssVar: 'var(--cms-space-sm)' },
    { label: 'MD', cssVar: 'var(--cms-space-md)' },
    { label: 'LG', cssVar: 'var(--cms-space-lg)' },
    { label: 'XL', cssVar: 'var(--cms-space-xl)' },
    { label: '2XL', cssVar: 'var(--cms-space-2xl)' },
];

const radiusTokens = [
    { label: 'None', cssVar: 'var(--cms-radius-none)' },
    { label: 'SM', cssVar: 'var(--cms-radius-sm)' },
    { label: 'MD', cssVar: 'var(--cms-radius-md)' },
    { label: 'LG', cssVar: 'var(--cms-radius-lg)' },
    { label: 'Full', cssVar: 'var(--cms-radius-full)' },
];

const shadowTokens = [
    { label: 'None', cssVar: 'var(--cms-shadow-none)' },
    { label: 'SM', cssVar: 'var(--cms-shadow-sm)' },
    { label: 'MD', cssVar: 'var(--cms-shadow-md)' },
    { label: 'LG', cssVar: 'var(--cms-shadow-lg)' },
    { label: 'XL', cssVar: 'var(--cms-shadow-xl)' },
];

function detachToken(prop: string, fallback: string): void {
    const raw = val(prop).trim();
    const match = raw.match(/^var\((--cms-[a-z0-9-]+)\)$/i);
    if (match && typeof window !== 'undefined') {
        const resolved = getComputedStyle(document.documentElement).getPropertyValue(match[1]).trim();
        if (resolved) {
            setProp(prop, resolved);
            return;
        }
    }
    setProp(prop, fallback);
}

const activeFont = computed(() => resolveFontDefinition(val('font_family')));

const activeWeightNum = computed(() => {
    const n = Number(val('font_weight'));
    return Number.isFinite(n) && n > 0 ? n : 400;
});

const isActiveWeightSynthetic = computed(() => {
    if (!val('font_weight')) return false;
    return !isNativeFontWeight(val('font_family'), activeWeightNum.value);
});

function onFontFamilyChange(newFamily: string): void {
    setProp('font_family', newFamily);
    const currentW = Number(val('font_weight'));
    if (Number.isFinite(currentW) && currentW > 0 && !isNativeFontWeight(newFamily, currentW)) {
        setProp('font_weight', String(nearestNativeWeight(newFamily, currentW)));
    }
}


function setProp(prop: string, value: string): void {
    emit('updateStyle', prop, value);
}

function addClass(): void {
    const slug = newClass.value.trim().toLowerCase().replace(/[^a-z0-9-]+/g, '-').replace(/^-|-$/g, '');
    if (!slug) return;
    emit('attachClass', slug);
    newClass.value = '';
}

function swatchActive(prop: string, hex: string): boolean {
    return val(prop).toLowerCase() === hex.toLowerCase();
}
</script>

<template>
    <div class="min-w-0 space-y-3 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-gray-50 p-2 dark:border-gray-700 dark:bg-gray-800/60">
            <div class="flex items-center gap-1.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-gray-500">
                    Style · {{ breakpoint === 'base' ? 'Desktop' : breakpoint }}
                </p>
                <span
                    v-if="activeOverrideCount > 0"
                    class="rounded-full bg-primary-600/15 px-1.5 py-0.5 text-[9px] font-semibold text-primary-600 dark:text-primary-400"
                    :title="`${activeOverrideCount} active style override(s) on this breakpoint`"
                >
                    {{ activeOverrideCount }}
                </span>
                <button
                    v-if="activeOverrideCount > 0"
                    type="button"
                    @click="resetBreakpointStyles"
                    class="text-[10px] font-medium text-gray-500 underline-offset-2 hover:text-red-600 hover:underline"
                    title="Reset all styles for this breakpoint and state"
                >
                    Reset
                </button>
                <button
                    v-if="breakpoint !== 'base'"
                    type="button"
                    data-copy-from-desktop="true"
                    @click="emit('copyBreakpoint', 'base')"
                    class="text-[10px] font-medium text-primary-600 underline-offset-2 hover:underline dark:text-primary-400"
                    title="Copy Desktop (base) styles to this breakpoint"
                >
                    Copy Base
                </button>
                <button
                    v-if="comparisonRows.length > 0"
                    type="button"
                    data-responsive-compare-toggle="true"
                    @click="showBreakpointCompare = !showBreakpointCompare"
                    class="text-[10px] font-medium text-gray-500 underline-offset-2 hover:text-gray-800 hover:underline dark:text-gray-400"
                    title="Compare styles across Desktop, Tablet, and Mobile"
                >
                    {{ showBreakpointCompare ? 'Hide Compare' : 'Compare' }}
                </button>
            </div>
            <div class="flex items-center gap-1.5">
                <button
                    type="button"
                    data-open-style-library="true"
                    @click="emit('openStyleLibrary')"
                    class="whitespace-nowrap rounded-md border border-gray-300 px-2 py-1 text-[10px] font-semibold text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700"
                    title="Open Style Presets Library"
                >
                    Style Presets
                </button>
                <div class="inline-flex shrink-0 rounded-lg bg-gray-200/70 p-0.5 dark:bg-gray-900">
                <button
                    type="button"
                    @click="mode = 'simple'"
                    class="whitespace-nowrap rounded-md px-2 py-1 text-[10px] font-semibold"
                    :class="mode === 'simple' ? 'bg-white text-gray-900 shadow-sm dark:bg-gray-700 dark:text-white' : 'text-gray-500'"
                >
                    Simple
                </button>
                <button
                    type="button"
                    @click="mode = 'advanced'"
                    class="whitespace-nowrap rounded-md px-2 py-1 text-[10px] font-semibold"
                    :class="mode === 'advanced' ? 'bg-white text-gray-900 shadow-sm dark:bg-gray-700 dark:text-white' : 'text-gray-500'"
                >
                    Advanced
                </button>
                </div>
            </div>
        </div>

        <!-- Phase 8: Breakpoint Comparison Table -->
        <div
            v-if="showBreakpointCompare && comparisonRows.length > 0"
            data-responsive-compare-table="true"
            class="rounded-lg border border-gray-200 bg-white p-2 text-[10px] dark:border-gray-700 dark:bg-gray-900/60"
        >
            <div class="mb-1 flex items-center justify-between font-semibold text-gray-600 dark:text-gray-300">
                <span>Breakpoint Comparison ({{ styleState }})</span>
            </div>
            <div class="max-h-40 space-y-1 overflow-y-auto">
                <div
                    v-for="row in comparisonRows"
                    :key="row.prop"
                    class="grid grid-cols-[1.2fr_1fr_1fr_1fr] items-center gap-1 border-t border-gray-100 pt-1 dark:border-gray-800"
                >
                    <span class="truncate font-mono text-[9px] text-gray-500">{{ row.prop }}</span>
                    <span class="truncate" :class="row.base.source === 'own' ? 'font-semibold text-gray-900 dark:text-gray-100' : 'text-gray-400'">
                        {{ row.base.value || '—' }}
                    </span>
                    <span class="truncate" :class="row.tablet.source === 'own' ? 'font-semibold text-primary-600 dark:text-primary-400' : 'text-gray-400'">
                        {{ row.tablet.value || '—' }}
                    </span>
                    <span class="truncate" :class="row.mobile.source === 'own' ? 'font-semibold text-amber-600 dark:text-amber-400' : 'text-gray-400'">
                        {{ row.mobile.value || '—' }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Phase 8: Responsive Diagnostics -->
        <div
            v-if="responsiveIssues.length > 0"
            data-responsive-diagnostics="true"
            class="space-y-1.5 rounded-lg border border-amber-200 bg-amber-50/70 p-2 text-[10px] dark:border-amber-800/60 dark:bg-amber-950/30"
        >
            <div class="font-semibold text-amber-800 dark:text-amber-300">
                Responsive Diagnostics ({{ responsiveIssues.length }})
            </div>
            <div v-for="issue in responsiveIssues" :key="issue.id" class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-medium text-amber-900 dark:text-amber-200">{{ issue.message }}</p>
                    <p class="text-[9px] text-amber-700/80 dark:text-amber-400/80">{{ issue.recommendation }}</p>
                </div>
                <button
                    v-if="issue.safeFix"
                    type="button"
                    :data-responsive-fix="issue.id"
                    @click="setStyle(issue.safeFix.prop, issue.safeFix.value)"
                    class="shrink-0 rounded bg-amber-600 px-1.5 py-0.5 text-[9px] font-semibold text-white hover:bg-amber-500"
                >
                    {{ issue.safeFix.label }}
                </button>
            </div>
        </div>

        <!-- Simple mode -->
        <div v-if="mode === 'simple'" class="space-y-3">
            <section class="rounded-xl border border-gray-200 p-2.5 dark:border-gray-700">
                <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
                    <h4 class="font-semibold">Text</h4>
                    <span class="text-[10px] text-gray-400">Size, weight and color</span>
                </div>

                <label class="mt-3 block text-[10px] font-semibold uppercase tracking-wider text-gray-500">Text size</label>
                <div class="mt-1 grid grid-cols-4 gap-1">
                    <button
                        v-for="size in textSizes"
                        :key="size.value"
                        type="button"
                        @click="setProp('font_size', size.value)"
                        class="rounded-md border py-1.5 text-[10px] font-medium"
                        :class="val('font_size') === size.value ? 'border-primary-600 bg-primary-600 text-white' : 'border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800'"
                    >
                        {{ size.label }}
                    </button>
                </div>

                <div class="mt-3 space-y-3">
                    <label class="block">
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">Weight</span>
                        <select
                            :value="val('font_weight')"
                            @change="setProp('font_weight', ($event.target as HTMLSelectElement).value)"
                            class="mt-1 w-full rounded-md border border-gray-300 px-2 py-1.5 text-[11px] dark:border-gray-700 dark:bg-gray-800"
                        >
                            <option value="">Default</option>
                            <option value="300">Light (300)</option>
                            <option value="400">Normal (400)</option>
                            <option value="500">Medium (500)</option>
                            <option value="600">Semi Bold (600)</option>
                            <option value="700">Bold (700)</option>
                            <option value="800">Extra Bold (800)</option>
                        </select>
                    </label>

                    <div>
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">Alignment</span>
                        <div class="mt-1 grid grid-cols-3 gap-1">
                            <button
                                v-for="alignment in ['left', 'center', 'right']"
                                :key="alignment"
                                type="button"
                                @click="setProp('alignment', alignment)"
                                class="whitespace-nowrap rounded-md border py-1.5 text-[10px] capitalize"
                                :class="val('alignment') === alignment ? 'border-primary-600 bg-primary-600 text-white' : 'border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800'"
                            >
                                {{ alignment }}
                            </button>
                        </div>
                    </div>
                </div>

                <span class="mt-3 block text-[10px] font-semibold uppercase tracking-wider text-gray-500">Text color</span>
                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                    <button
                        type="button"
                        title="Default text color"
                        @click="setProp('text_color', '')"
                        class="rounded-md border border-gray-300 px-2 py-1 text-[10px] dark:border-gray-700"
                    >
                        Default
                    </button>
                    <button
                        v-for="(hex, name) in brandSwatches"
                        :key="name"
                        type="button"
                        :title="name"
                        @click="setProp('text_color', hex)"
                        class="h-6 w-6 rounded-full border-2"
                        :class="swatchActive('text_color', hex) ? 'border-primary-600' : 'border-gray-200 dark:border-gray-700'"
                        :style="{ backgroundColor: hex }"
                    ></button>
                </div>
                <input
                    type="text"
                    :value="val('text_color')"
                    @change="setProp('text_color', ($event.target as HTMLInputElement).value)"
                    placeholder="Or type a hex color, e.g. #0f172a"
                    class="mt-2 w-full rounded-md border border-gray-300 px-2 py-1.5 text-[11px] dark:border-gray-700 dark:bg-gray-800"
                />
            </section>

            <section class="rounded-xl border border-gray-200 p-2.5 dark:border-gray-700">
                <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
                    <h4 class="font-semibold">Background</h4>
                    <span class="text-[10px] text-gray-400">Behind this block</span>
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                    <button
                        type="button"
                        title="No background"
                        @click="setProp('background', '')"
                        class="rounded-md border border-gray-300 px-2 py-1 text-[10px] dark:border-gray-700"
                    >
                        None
                    </button>
                    <button
                        v-for="(hex, name) in brandSwatches"
                        :key="name"
                        type="button"
                        :title="name"
                        @click="setProp('background', hex)"
                        class="h-6 w-6 rounded-full border-2"
                        :class="swatchActive('background', hex) ? 'border-primary-600' : 'border-gray-200 dark:border-gray-700'"
                        :style="{ backgroundColor: hex }"
                    ></button>
                </div>
                <input
                    type="text"
                    :value="val('background')"
                    @change="setProp('background', ($event.target as HTMLInputElement).value)"
                    placeholder="Or type a hex color, e.g. #f8fafc"
                    class="mt-2 w-full rounded-md border border-gray-300 px-2 py-1.5 text-[11px] dark:border-gray-700 dark:bg-gray-800"
                />
            </section>

            <section class="rounded-xl border border-gray-200 p-2.5 dark:border-gray-700">
                <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
                    <h4 class="font-semibold">Spacing</h4>
                    <span class="text-[10px] text-gray-400">Breathing room</span>
                </div>

                <span class="mt-2 block text-[10px] font-semibold uppercase tracking-wider text-gray-500">Space inside the block</span>
                <div class="mt-1 grid grid-cols-2 gap-1">
                    <button
                        v-for="preset in paddingSizes"
                        :key="preset.value"
                        type="button"
                        @click="setProp('padding', preset.value)"
                        class="rounded-md border px-1 py-1.5 text-[10px]"
                        :class="val('padding') === preset.value ? 'border-primary-600 bg-primary-600 text-white' : 'border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800'"
                    >
                        {{ preset.label }}
                    </button>
                </div>

                <span class="mt-3 block text-[10px] font-semibold uppercase tracking-wider text-gray-500">Space outside the block</span>
                <div class="mt-1 grid grid-cols-2 gap-1">
                    <button
                        v-for="preset in marginSizes"
                        :key="preset.value"
                        type="button"
                        @click="setProp('margin', preset.value)"
                        class="rounded-md border px-1 py-1.5 text-[10px]"
                        :class="val('margin') === preset.value ? 'border-primary-600 bg-primary-600 text-white' : 'border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800'"
                    >
                        {{ preset.label }}
                    </button>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 p-2.5 dark:border-gray-700">
                <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
                    <h4 class="font-semibold">Shape &amp; depth</h4>
                    <span class="text-[10px] text-gray-400">Corners and shadow</span>
                </div>

                <span class="mt-2 block text-[10px] font-semibold uppercase tracking-wider text-gray-500">Corners</span>
                <div class="mt-1 grid grid-cols-2 gap-1">
                    <button
                        v-for="preset in cornerSizes"
                        :key="preset.value"
                        type="button"
                        @click="setProp('border_radius', preset.value)"
                        class="rounded-md border px-1 py-1.5 text-[10px]"
                        :class="val('border_radius') === preset.value ? 'border-primary-600 bg-primary-600 text-white' : 'border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800'"
                    >
                        {{ preset.label }}
                    </button>
                </div>

                <span class="mt-3 block text-[10px] font-semibold uppercase tracking-wider text-gray-500">Shadow</span>
                <div class="mt-1 grid grid-cols-2 gap-1">
                    <button
                        v-for="preset in shadows"
                        :key="preset.value"
                        type="button"
                        @click="setProp('box_shadow', preset.value)"
                        class="rounded-md border px-1 py-1.5 text-[10px]"
                        :class="val('box_shadow') === preset.value ? 'border-primary-600 bg-primary-600 text-white' : 'border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800'"
                    >
                        {{ preset.label }}
                    </button>
                </div>
            </section>
        </div>

        <!-- Advanced mode -->
        <div v-else class="space-y-2.5">
            <!-- Classes & State Bar -->
            <div class="space-y-2 rounded border border-gray-200 p-2 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Classes &middot; {{ breakpoint.toUpperCase() }}</span>
                    <select
                        :value="styleState"
                        @change="emit('update:styleState', ($event.target as HTMLSelectElement).value as StyleState)"
                        class="rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800"
                    >
                        <option value="normal">Normal</option>
                        <option value="hover">Hover</option>
                        <option value="focus">Focus</option>
                        <option value="focus-visible">Focus Visible</option>
                        <option value="active">Active</option>
                    </select>
                </div>
                <div class="flex flex-wrap items-center gap-1">
                    <span class="rounded-full bg-pink-600 px-2 py-0.5 text-[10px] font-semibold text-white">local</span>
                    <span
                        v-for="slug in block.global_classes ?? []"
                        :key="slug"
                        class="inline-flex items-center gap-1 rounded-full bg-gray-200 px-2 py-0.5 text-[10px] font-medium dark:bg-gray-700"
                    >
                        .{{ slug }}
                        <button type="button" @click="emit('detachClass', slug)" class="hover:text-red-500">&times;</button>
                    </span>
                </div>
                <div class="flex gap-1">
                    <input v-model="newClass" list="cms-client-first-classes" type="text" placeholder="Attach class (e.g. button-primary)…" @keyup.enter="addClass" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                    <datalist id="cms-client-first-classes">
                        <option v-for="cls in CLIENT_FIRST_SUGGESTIONS" :key="cls" :value="cls" />
                    </datalist>
                    <button type="button" @click="addClass" class="shrink-0 rounded bg-primary-600 px-2 py-1 text-[10px] font-semibold text-white">+</button>
                </div>
            </div>

            <!-- Typography -->
            <details open class="rounded border border-gray-200 p-2 dark:border-gray-700">
                <summary class="cursor-pointer font-semibold">Typography</summary>
                <div class="mt-2 space-y-2">
                    <select
                        :value="val('font_family')"
                        @change="onFontFamilyChange(($event.target as HTMLSelectElement).value)"
                        aria-label="Font family"
                        class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800"
                    >
                        <option v-for="font in FONT_LIBRARY" :key="font.id" :value="font.cssValue">
                            {{ font.label }} · {{ font.category }}
                        </option>
                    </select>
                    <div class="grid grid-cols-2 gap-1.5">
                        <input type="text" :value="val('font_size')" @change="setProp('font_size', ($event.target as HTMLInputElement).value)" placeholder="Size (1rem)" aria-label="Font size" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                        <select :value="val('font_weight')" @change="setProp('font_weight', ($event.target as HTMLSelectElement).value)" aria-label="Font weight" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800">
                            <option value="">Weight</option>
                            <option v-for="w in ALL_FONT_WEIGHTS" :key="w.value" :value="String(w.value)">
                                {{ w.label }} ({{ w.value }}){{ isNativeFontWeight(val('font_family'), w.value) ? '' : ' · synthetic' }}
                            </option>
                        </select>
                        <input type="text" :value="val('line_height')" @change="setProp('line_height', ($event.target as HTMLInputElement).value)" placeholder="Line height (1.5)" aria-label="Line height" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                        <input type="text" :value="val('letter_spacing')" @change="setProp('letter_spacing', ($event.target as HTMLInputElement).value)" placeholder="Tracking (0.02em)" aria-label="Letter spacing" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                        <select :value="val('text_transform')" @change="setProp('text_transform', ($event.target as HTMLSelectElement).value)" aria-label="Text transform" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800">
                            <option value="">Transform</option>
                            <option value="none">None</option>
                            <option value="uppercase">Uppercase</option>
                            <option value="lowercase">Lowercase</option>
                            <option value="capitalize">Capitalize</option>
                        </select>
                        <select :value="val('text_decoration')" @change="setProp('text_decoration', ($event.target as HTMLSelectElement).value)" aria-label="Text decoration" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800">
                            <option value="">Decoration</option>
                            <option value="none">None</option>
                            <option value="underline">Underline</option>
                            <option value="line-through">Line-through</option>
                        </select>
                    </div>
                    <StyleTypographyEditor
                        :font-style="val('font_style')"
                        :font-stretch="val('font_stretch')"
                        :font-optical-sizing="val('font_optical_sizing')"
                        :text-decoration-color="val('text_decoration_color')"
                        :text-decoration-thickness="val('text_decoration_thickness')"
                        :text-underline-offset="val('text_underline_offset')"
                        :text-indent="val('text_indent')"
                        :word-break="val('word_break')"
                        :overflow-wrap="val('overflow_wrap')"
                        :text-overflow="val('text_overflow')"
                        :vertical-align="val('vertical_align')"
                        :text-shadow="val('text_shadow')"
                        @update-style="(p, v) => setProp(p, v)"
                    />
                    <!-- Live Typography Preview -->
                    <div class="rounded border border-gray-200 bg-gray-50 px-2 py-1.5 dark:border-gray-700 dark:bg-gray-800/60">
                        <div class="flex items-center justify-between text-[9px] text-gray-500">
                            <span>{{ activeFont.label }}</span>
                            <span :class="isActiveWeightSynthetic ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400'" class="font-semibold">
                                {{ isActiveWeightSynthetic ? 'Synthetic weight' : 'Native weight' }}
                            </span>
                        </div>
                        <p
                            class="mt-1 truncate text-xs text-gray-900 dark:text-white"
                            :style="{
                                fontFamily: val('font_family') || undefined,
                                fontWeight: val('font_weight') || '400',
                                textTransform: (val('text_transform') as any) || undefined,
                            }"
                        >
                            Aa Bb Cc — Quick brown fox 123
                        </p>
                    </div>
                    <div class="grid grid-cols-3 gap-1">
                        <button
                            v-for="a in ['left', 'center', 'right']"
                            :key="a"
                            type="button"
                            @click="setProp('alignment', a)"
                            :class="val('alignment') === a ? 'border-primary-600 bg-primary-600 font-semibold text-white' : 'border-gray-200 dark:border-gray-700'"
                            class="rounded border py-1 text-center text-[10px] capitalize"
                        >{{ a }}</button>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="(hex, name) in brandSwatches"
                            :key="name"
                            type="button"
                            :title="`${name} (${hex})`"
                            @click="setProp('text_color', hex)"
                            class="h-5 w-5 rounded-full border border-gray-300"
                            :style="{ backgroundColor: hex }"
                        ></button>
                    </div>
                    <input type="text" :value="val('text_color')" @change="setProp('text_color', ($event.target as HTMLInputElement).value)" placeholder="Text color (#0f172a)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                </div>
            </details>

            <!-- 6. Background -->
            <details class="rounded border border-gray-200 p-2 dark:border-gray-700">
                <summary class="cursor-pointer font-semibold">Background</summary>
                <div class="mt-2 space-y-2">
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="(hex, name) in brandSwatches"
                            :key="name"
                            type="button"
                            :title="`${name} (${hex})`"
                            @click="setProp('background', hex)"
                            class="h-5 w-5 rounded-full border border-gray-300"
                            :style="{ backgroundColor: hex }"
                        ></button>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <select
                            :value="isTokenRef('background') ? val('background') : ''"
                            @change="setProp('background', ($event.target as HTMLSelectElement).value)"
                            aria-label="Global background color token"
                            class="min-w-0 flex-1 rounded border border-gray-300 px-2 py-1 text-[10px] dark:border-gray-700 dark:bg-gray-800"
                        >
                            <option value="">Color token…</option>
                            <option v-for="t in colorTokens" :key="t.cssVar" :value="t.cssVar">{{ t.label }} ({{ t.cssVar }})</option>
                        </select>
                        <button v-if="isTokenRef('background')" type="button" @click="detachToken('background', '#ffffff')" class="shrink-0 text-[10px] font-medium text-amber-600 hover:underline">Detach</button>
                    </div>
                    <input type="text" :value="val('background')" @change="setProp('background', ($event.target as HTMLInputElement).value)" placeholder="Background (#ffffff)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                    <StyleBackgroundEditor
                        :model-value="val('bg_gradient')"
                        :background-clip="val('background_clip')"
                        :background-origin="val('background_origin')"
                        :background-blend-mode="val('background_blend_mode')"
                        @update:model-value="setProp('bg_gradient', $event)"
                        @update-style="(p, v) => setProp(p, v)"
                    />
                    <div class="flex items-center gap-1.5">
                        <select
                            :value="isTokenRef('box_shadow') ? val('box_shadow') : ''"
                            @change="setProp('box_shadow', ($event.target as HTMLSelectElement).value)"
                            aria-label="Global shadow token"
                            class="min-w-0 flex-1 rounded border border-gray-300 px-2 py-1 text-[10px] dark:border-gray-700 dark:bg-gray-800"
                        >
                            <option value="">Shadow token…</option>
                            <option v-for="t in shadowTokens" :key="t.cssVar" :value="t.cssVar">{{ t.label }} ({{ t.cssVar }})</option>
                        </select>
                        <button v-if="isTokenRef('box_shadow')" type="button" @click="detachToken('box_shadow', 'md')" class="shrink-0 text-[10px] font-medium text-amber-600 hover:underline">Detach</button>
                    </div>
                    <StyleShadowEditor :model-value="val('box_shadow')" @update:model-value="setProp('box_shadow', $event)" />
                    <StyleEffectsPanel
                        :filter-value="val('filter')"
                        :backdrop-filter-value="val('backdrop_filter')"
                        :text-shadow-value="val('text_shadow')"
                        :outline-width-value="val('outline_width')"
                        :outline-style-value="val('outline_style')"
                        :outline-color-value="val('outline_color')"
                        :outline-offset-value="val('outline_offset')"
                        :mix-blend-mode-value="val('mix_blend_mode')"
                        :bg-blend-mode-value="val('background_blend_mode')"
                        :clip-path-value="val('clip_path')"
                        @update-style="(p, v) => setProp(p, v)"
                        @update-styles-batch="(entries) => { for (const [k, v] of Object.entries(entries)) setProp(k, v); }"
                    />
                    <div class="grid grid-cols-2 gap-1.5">
                        <select :value="val('bg_size')" @change="setProp('bg_size', ($event.target as HTMLSelectElement).value)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800">
                            <option value="">BG Size</option>
                            <option value="auto">Auto</option>
                            <option value="cover">Cover</option>
                            <option value="contain">Contain</option>
                        </select>
                        <select :value="val('bg_position')" @change="setProp('bg_position', ($event.target as HTMLSelectElement).value)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800">
                            <option value="">BG Position</option>
                            <option value="center">Center</option>
                            <option value="top">Top</option>
                            <option value="bottom">Bottom</option>
                            <option value="left">Left</option>
                            <option value="right">Right</option>
                        </select>
                    </div>
                </div>
            </details>

            <!-- 7. Border -->
            <details class="rounded border border-gray-200 p-2 dark:border-gray-700">
                <summary class="cursor-pointer font-semibold">Border</summary>
                <div class="mt-2 grid grid-cols-2 gap-1.5">
                    <input type="text" :value="val('border_width')" @change="setProp('border_width', ($event.target as HTMLInputElement).value)" placeholder="Width (1px)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                    <select :value="val('border_style')" @change="setProp('border_style', ($event.target as HTMLSelectElement).value)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800">
                        <option value="">Style</option>
                        <option value="none">None</option>
                        <option value="solid">Solid</option>
                        <option value="dashed">Dashed</option>
                        <option value="dotted">Dotted</option>
                    </select>
                    <input type="text" :value="val('border_color')" @change="setProp('border_color', ($event.target as HTMLInputElement).value)" placeholder="Color (#e2e8f0)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                    <input type="text" :value="val('border_radius')" @change="setProp('border_radius', ($event.target as HTMLInputElement).value)" placeholder="Radius (0.5rem)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                </div>
            </details>

            <!-- 8. Effects -->
            <details class="rounded border border-gray-200 p-2 dark:border-gray-700">
                <summary class="cursor-pointer font-semibold">Effects</summary>
                <div class="mt-2 grid grid-cols-2 gap-1.5">
                    <select :value="val('box_shadow')" @change="setProp('box_shadow', ($event.target as HTMLSelectElement).value)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800">
                        <option value="">Shadow</option>
                        <option value="none">None</option>
                        <option value="sm">Small</option>
                        <option value="md">Medium</option>
                        <option value="lg">Large</option>
                        <option value="xl">XL</option>
                    </select>
                    <input type="text" :value="val('opacity')" @change="setProp('opacity', ($event.target as HTMLInputElement).value)" placeholder="Opacity (1)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                    <input type="text" :value="val('transform')" @change="setProp('transform', ($event.target as HTMLInputElement).value)" placeholder="translateY(-2px)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                    <select :value="val('transition')" @change="setProp('transition', ($event.target as HTMLSelectElement).value)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800">
                        <option value="">Transition</option>
                        <option value="all 150ms ease">150ms</option>
                        <option value="all 200ms ease">200ms</option>
                        <option value="all 300ms ease">300ms</option>
                    </select>
                </div>
            </details>
        </div>
    </div>
</template>
