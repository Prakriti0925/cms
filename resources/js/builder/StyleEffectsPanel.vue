<script setup lang="ts">
import { ref, watch } from 'vue';
import {
    BACKDROP_PRESETS,
    CLIP_PATH_PRESETS,
    DEFAULT_FILTERS,
    parseFilters,
    serializeFilters,
    type FilterState,
} from './styleEffectsEngine';

const props = defineProps<{
    filterValue: string;
    backdropFilterValue: string;
    textShadowValue: string;
    outlineWidthValue: string;
    outlineStyleValue: string;
    outlineColorValue: string;
    outlineOffsetValue: string;
    mixBlendModeValue: string;
    bgBlendModeValue: string;
    clipPathValue: string;
    readOnly?: boolean;
}>();

const emit = defineEmits<{
    (e: 'updateStyle', prop: string, value: string): void;
    (e: 'updateStylesBatch', entries: Record<string, string>): void;
}>();

const filters = ref<FilterState>(parseFilters(props.filterValue));
watch(() => props.filterValue, (next) => {
    if (next !== serializeFilters(filters.value)) {
        filters.value = parseFilters(next);
    }
});

function commitFilters(): void {
    if (props.readOnly) return;
    emit('updateStyle', 'filter', serializeFilters(filters.value));
}

function resetFilters(): void {
    if (props.readOnly) return;
    filters.value = { ...DEFAULT_FILTERS };
    emit('updateStyle', 'filter', '');
}

const blendModes = ['normal', 'multiply', 'screen', 'overlay', 'darken', 'lighten', 'color-dodge', 'color-burn', 'hard-light', 'soft-light', 'difference', 'exclusion', 'luminosity'] as const;
const textShadowPresets = [
    { label: 'None', value: '' },
    { label: 'Subtle', value: '0px 1px 2px rgba(0, 0, 0, 0.25)' },
    { label: 'Medium', value: '0px 2px 6px rgba(0, 0, 0, 0.35)' },
    { label: 'Glow', value: '0px 0px 12px rgba(79, 70, 229, 0.55)' },
] as const;
</script>

<template>
    <div class="space-y-3 text-[11px]" data-style-effects-panel="true">
        <!-- Filters -->
        <div class="space-y-1.5 rounded-lg border border-gray-200 p-2 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500">CSS Filters</span>
                <button v-if="filterValue" type="button" data-filter-reset="true" @click="resetFilters" class="text-[10px] text-gray-400 hover:text-red-500">Reset</button>
            </div>
            <div class="grid grid-cols-2 gap-x-2 gap-y-1">
                <label class="flex flex-col text-[9px] text-gray-500">
                    <span>Blur ({{ filters.blur }}px)</span>
                    <input type="range" min="0" max="24" step="1" v-model.number="filters.blur" @change="commitFilters" data-filter-blur="true" class="h-1 accent-indigo-600" />
                </label>
                <label class="flex flex-col text-[9px] text-gray-500">
                    <span>Brightness ({{ filters.brightness }}%)</span>
                    <input type="range" min="0" max="200" step="5" v-model.number="filters.brightness" @change="commitFilters" class="h-1 accent-indigo-600" />
                </label>
                <label class="flex flex-col text-[9px] text-gray-500">
                    <span>Contrast ({{ filters.contrast }}%)</span>
                    <input type="range" min="0" max="200" step="5" v-model.number="filters.contrast" @change="commitFilters" class="h-1 accent-indigo-600" />
                </label>
                <label class="flex flex-col text-[9px] text-gray-500">
                    <span>Grayscale ({{ filters.grayscale }}%)</span>
                    <input type="range" min="0" max="100" step="5" v-model.number="filters.grayscale" @change="commitFilters" class="h-1 accent-indigo-600" />
                </label>
                <label class="flex flex-col text-[9px] text-gray-500">
                    <span>Saturate ({{ filters.saturate }}%)</span>
                    <input type="range" min="0" max="200" step="5" v-model.number="filters.saturate" @change="commitFilters" class="h-1 accent-indigo-600" />
                </label>
                <label class="flex flex-col text-[9px] text-gray-500">
                    <span>Hue ({{ filters.hueRotate }}°)</span>
                    <input type="range" min="-180" max="180" step="5" v-model.number="filters.hueRotate" @change="commitFilters" class="h-1 accent-indigo-600" />
                </label>
            </div>
        </div>

        <!-- Backdrop Filter / Glassmorphism -->
        <div class="space-y-1.5 rounded-lg border border-gray-200 p-2 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Glassmorphism</span>
                <button v-if="backdropFilterValue" type="button" @click="emit('updateStyle', 'backdrop_filter', '')" class="text-[10px] text-gray-400 hover:text-red-500">Reset</button>
            </div>
            <div class="grid grid-cols-2 gap-1">
                <button
                    v-for="p in BACKDROP_PRESETS"
                    :key="p.label"
                    type="button"
                    :data-glass-preset="p.label"
                    @click="emit('updateStylesBatch', { backdrop_filter: p.backdrop_filter, bg_color: p.bg_color })"
                    class="rounded border border-gray-200 px-1.5 py-1 text-[10px] font-medium hover:bg-indigo-50 dark:border-gray-700 dark:hover:bg-indigo-950/30"
                >
                    {{ p.label }}
                </button>
            </div>
        </div>

        <!-- Text Shadow -->
        <div class="space-y-1.5 rounded-lg border border-gray-200 p-2 dark:border-gray-700">
            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Text Shadow</span>
            <div class="grid grid-cols-4 gap-1">
                <button
                    v-for="ts in textShadowPresets"
                    :key="ts.label"
                    type="button"
                    @click="emit('updateStyle', 'text_shadow', ts.value)"
                    :class="textShadowValue === ts.value ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                    class="rounded py-1 text-[9px] font-semibold"
                >
                    {{ ts.label }}
                </button>
            </div>
        </div>

        <!-- Outline & Focus Ring -->
        <div class="space-y-1.5 rounded-lg border border-gray-200 p-2 dark:border-gray-700">
            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Outline & Focus Ring</span>
            <div class="grid grid-cols-3 gap-1">
                <input type="text" :value="outlineWidthValue" placeholder="2px" data-outline-width="true" @change="emit('updateStyle', 'outline_width', ($event.target as HTMLInputElement).value.trim())" class="rounded border border-gray-300 px-1.5 py-0.5 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                <select :value="outlineStyleValue" data-outline-style="true" @change="emit('updateStyle', 'outline_style', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800">
                    <option value="">Style</option>
                    <option value="solid">Solid</option>
                    <option value="dashed">Dashed</option>
                    <option value="dotted">Dotted</option>
                    <option value="none">None</option>
                </select>
                <input type="text" :value="outlineOffsetValue" placeholder="2px" data-outline-offset="true" @change="emit('updateStyle', 'outline_offset', ($event.target as HTMLInputElement).value.trim())" class="rounded border border-gray-300 px-1.5 py-0.5 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800" />
            </div>
            <input type="color" :value="outlineColorValue || '#4f46e5'" @change="emit('updateStyle', 'outline_color', ($event.target as HTMLInputElement).value)" aria-label="Outline color" class="h-5 w-full cursor-pointer rounded border border-gray-300 bg-transparent p-0" />
        </div>

        <!-- Blend Modes & Clip Path -->
        <div class="grid grid-cols-2 gap-1.5 rounded-lg border border-gray-200 p-2 dark:border-gray-700">
            <label class="flex flex-col gap-0.5 text-[9px] font-bold uppercase text-gray-500">
                Mix Blend
                <select :value="mixBlendModeValue" data-mix-blend="true" @change="emit('updateStyle', 'mix_blend_mode', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 text-[10px] font-normal dark:border-gray-700 dark:bg-gray-800">
                    <option value="">Default</option>
                    <option v-for="m in blendModes" :key="m" :value="m">{{ m }}</option>
                </select>
            </label>
            <label class="flex flex-col gap-0.5 text-[9px] font-bold uppercase text-gray-500">
                Clip Path
                <select :value="clipPathValue" data-clip-path="true" @change="emit('updateStyle', 'clip_path', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 text-[10px] font-normal dark:border-gray-700 dark:bg-gray-800">
                    <option v-for="c in CLIP_PATH_PRESETS" :key="c.label" :value="c.value">{{ c.label }}</option>
                </select>
            </label>
        </div>
    </div>
</template>
