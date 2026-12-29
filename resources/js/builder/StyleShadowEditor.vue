<script setup lang="ts">
import { ref, watch } from 'vue';
import { parseBoxShadows, serializeBoxShadows, type ShadowLayer } from './styleEffectsEngine';

const props = defineProps<{
    modelValue: string;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

function defaultLayer(): ShadowLayer {
    return { x: 0, y: 8, blur: 20, spread: 0, color: '#0f172a', opacity: 0.2, inset: false };
}

const layers = ref<ShadowLayer[]>([defaultLayer()]);

function hydrate(val: string): void {
    const parsed = parseBoxShadows(val);
    if (parsed.length > 0) {
        layers.value = parsed;
    } else {
        layers.value = [defaultLayer()];
    }
}

hydrate(props.modelValue);
watch(() => props.modelValue, (next) => {
    if (!next) {
        layers.value = [defaultLayer()];
        return;
    }
    const serialized = serializeBoxShadows(layers.value);
    if (next !== serialized) hydrate(next);
});

function applyLayers(): void {
    emit('update:modelValue', serializeBoxShadows(layers.value));
}

function addLayer(): void {
    if (layers.value.length >= 5) return;
    layers.value.push({ x: 0, y: 2, blur: 6, spread: 0, color: '#0f172a', opacity: 0.12, inset: false });
    applyLayers();
}

function removeLayer(idx: number): void {
    if (layers.value.length <= 1) {
        emit('update:modelValue', '');
        return;
    }
    layers.value.splice(idx, 1);
    applyLayers();
}
</script>

<template>
    <div class="space-y-2 rounded-lg border border-gray-200 p-2 dark:border-gray-700" data-shadow-editor="true">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">Box Shadows ({{ layers.length }})</span>
            <div class="flex items-center gap-2">
                <button v-if="layers.length < 5" type="button" data-shadow-add="true" @click="addLayer" class="text-[10px] font-semibold text-indigo-600 hover:underline">+ Layer</button>
                <button v-if="modelValue" type="button" data-shadow-reset="true" @click="emit('update:modelValue', '')" class="text-[10px] text-gray-400 hover:text-red-500">Reset</button>
            </div>
        </div>

        <div class="grid grid-cols-4 gap-1">
            <button
                v-for="p in (['none', 'sm', 'md', 'lg'] as const)"
                :key="p"
                type="button"
                @click="emit('update:modelValue', p)"
                :class="modelValue === p ? 'border-primary-600 bg-primary-600 text-white' : 'border-gray-200 dark:border-gray-700'"
                class="rounded border py-1 text-[10px] uppercase"
            >
                {{ p }}
            </button>
        </div>

        <div v-for="(layer, idx) in layers" :key="idx" class="space-y-1.5 rounded border border-gray-200/80 p-1.5 dark:border-gray-700/80">
            <div class="grid grid-cols-4 gap-1">
                <input type="number" v-model.number="layer.x" @change="applyLayers" placeholder="X" aria-label="Shadow X offset" class="w-full rounded border border-gray-300 px-1 py-0.5 text-center text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                <input type="number" v-model.number="layer.y" @change="applyLayers" placeholder="Y" aria-label="Shadow Y offset" class="w-full rounded border border-gray-300 px-1 py-0.5 text-center text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                <input type="number" min="0" v-model.number="layer.blur" @change="applyLayers" placeholder="Blur" aria-label="Shadow blur" class="w-full rounded border border-gray-300 px-1 py-0.5 text-center text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                <input type="number" v-model.number="layer.spread" @change="applyLayers" placeholder="Spread" aria-label="Shadow spread" class="w-full rounded border border-gray-300 px-1 py-0.5 text-center text-[10px] dark:border-gray-700 dark:bg-gray-800" />
            </div>
            <div class="flex items-center justify-between gap-1.5">
                <input type="color" v-model="layer.color" @change="applyLayers" aria-label="Shadow color" class="h-5 w-6 cursor-pointer rounded border border-gray-300 bg-transparent p-0" />
                <input type="range" min="0" max="1" step="0.05" v-model.number="layer.opacity" @change="applyLayers" aria-label="Shadow opacity" class="h-1 flex-1 accent-indigo-600" />
                <span class="w-7 text-right font-mono text-[9px] text-gray-500">{{ Math.round(layer.opacity * 100) }}%</span>
                <label class="flex items-center gap-0.5 text-[9px] text-gray-600 dark:text-gray-300">
                    <input type="checkbox" v-model="layer.inset" @change="applyLayers" />
                    In
                </label>
                <button v-if="layers.length > 1" type="button" @click="removeLayer(idx)" class="text-[10px] text-red-500" title="Remove shadow layer">&times;</button>
            </div>
        </div>
    </div>
</template>
