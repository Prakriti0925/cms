<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import {
    BACKGROUND_PRESETS,
    createDefaultLayer,
    duplicateBackgroundLayer,
    parseBackgroundLayers,
    removeBackgroundLayer,
    reorderBackgroundLayers,
    serializeBackgroundLayers,
    type BackgroundLayer,
    type BackgroundLayerType,
} from './backgroundEngine';

const props = defineProps<{
    modelValue: string;
    backgroundClip: string;
    backgroundOrigin: string;
    backgroundBlendMode: string;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
    (e: 'updateStyle', prop: string, value: string): void;
}>();

let layerSeq = 1;
const layers = ref<BackgroundLayer[]>([]);

function hydrate(val: string): void {
    layers.value = parseBackgroundLayers(val);
}

hydrate(props.modelValue);
watch(() => props.modelValue, (next) => {
    const serialized = serializeBackgroundLayers(layers.value);
    if (next !== serialized) {
        hydrate(next);
    }
});

const previewCss = computed(() => serializeBackgroundLayers(layers.value) || props.modelValue || '');

function commit(): void {
    emit('update:modelValue', serializeBackgroundLayers(layers.value));
}

function addLayer(type: BackgroundLayerType): void {
    if (layers.value.length >= 6) return;
    layers.value.push(createDefaultLayer(type, `bgl-${++layerSeq}`));
    commit();
}

function moveLayer(idx: number, dir: -1 | 1): void {
    layers.value = reorderBackgroundLayers(layers.value, idx, idx + dir);
    commit();
}

function dupLayer(idx: number): void {
    layers.value = duplicateBackgroundLayer(layers.value, idx, `bgl-${++layerSeq}`);
    commit();
}

function delLayer(idx: number): void {
    layers.value = removeBackgroundLayer(layers.value, idx);
    commit();
}

function applyPreset(bg: string): void {
    hydrate(bg);
    emit('update:modelValue', bg);
}
</script>

<template>
    <div class="space-y-2 rounded-lg border border-gray-200 p-2 dark:border-gray-700" data-bg-designer="true">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Background Layers ({{ layers.length }})</span>
            <button v-if="modelValue" type="button" data-bg-clear="true" @click="layers = []; emit('update:modelValue', '')" class="text-[10px] text-gray-400 hover:text-red-500">Clear</button>
        </div>

        <div
            class="h-8 w-full rounded-md border border-gray-200 dark:border-gray-700"
            :style="{ backgroundImage: previewCss, backgroundSize: 'cover', backgroundPosition: 'center' }"
        ></div>

        <!-- Add Layer Buttons -->
        <div class="grid grid-cols-5 gap-1">
            <button type="button" data-bg-add="linear" @click="addLayer('linear')" class="rounded border border-gray-200 py-0.5 text-[9px] font-semibold hover:bg-indigo-50 dark:border-gray-700">+Linear</button>
            <button type="button" data-bg-add="radial" @click="addLayer('radial')" class="rounded border border-gray-200 py-0.5 text-[9px] font-semibold hover:bg-indigo-50 dark:border-gray-700">+Radial</button>
            <button type="button" data-bg-add="conic" @click="addLayer('conic')" class="rounded border border-gray-200 py-0.5 text-[9px] font-semibold hover:bg-indigo-50 dark:border-gray-700">+Conic</button>
            <button type="button" data-bg-add="image" @click="addLayer('image')" class="rounded border border-gray-200 py-0.5 text-[9px] font-semibold hover:bg-indigo-50 dark:border-gray-700">+Image</button>
            <button type="button" data-bg-add="solid" @click="addLayer('solid')" class="rounded border border-gray-200 py-0.5 text-[9px] font-semibold hover:bg-indigo-50 dark:border-gray-700">+Tint</button>
        </div>

        <!-- Curated Presets -->
        <div class="grid grid-cols-2 gap-1">
            <button
                v-for="p in BACKGROUND_PRESETS"
                :key="p.label"
                type="button"
                :data-bg-preset="p.label"
                @click="applyPreset(p.bg_gradient)"
                class="rounded border border-gray-200 px-1.5 py-0.5 text-[9px] font-medium hover:bg-indigo-50 dark:border-gray-700"
            >
                {{ p.label }}
            </button>
        </div>

        <!-- Layer Stack -->
        <div v-for="(layer, idx) in layers" :key="layer.id" class="space-y-1.5 rounded border border-gray-200/80 p-1.5 dark:border-gray-700/80" data-bg-layer-row="true">
            <div class="flex items-center justify-between gap-1 text-[10px]">
                <label class="flex items-center gap-1 font-semibold capitalize">
                    <input type="checkbox" v-model="layer.enabled" @change="commit" />
                    <span>{{ idx + 1 }}. {{ layer.type }}</span>
                </label>
                <div class="flex items-center gap-1">
                    <button type="button" :disabled="idx === 0" @click="moveLayer(idx, -1)" title="Move layer up" class="px-1 text-gray-500 disabled:opacity-30">↑</button>
                    <button type="button" :disabled="idx === layers.length - 1" @click="moveLayer(idx, 1)" title="Move layer down" class="px-1 text-gray-500 disabled:opacity-30">↓</button>
                    <button type="button" @click="dupLayer(idx)" title="Duplicate layer" class="px-1 text-gray-500">⧉</button>
                    <button type="button" @click="delLayer(idx)" title="Remove layer" class="px-1 text-red-500">&times;</button>
                </div>
            </div>

            <div v-if="layer.type === 'image'" class="space-y-1">
                <input
                    type="text"
                    v-model="layer.imageUrl"
                    @change="commit"
                    placeholder="/storage/image.jpg or https://..."
                    class="w-full rounded border border-gray-300 px-1.5 py-0.5 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800"
                />
            </div>

            <div v-else-if="layer.type === 'solid'" class="flex items-center gap-1.5">
                <input type="color" v-model="layer.color" @change="commit" class="h-5 w-6 cursor-pointer rounded border border-gray-300 bg-transparent p-0" />
                <input type="range" min="0" max="1" step="0.05" v-model.number="layer.opacity" @change="commit" class="h-1 flex-1 accent-indigo-600" />
                <span class="font-mono text-[9px] text-gray-500">{{ Math.round(layer.opacity * 100) }}%</span>
            </div>

            <div v-else class="space-y-1">
                <div v-if="layer.type === 'linear' || layer.type === 'conic'" class="flex items-center gap-1.5">
                    <span class="text-[9px] text-gray-500">Angle</span>
                    <input type="range" min="0" max="360" step="5" v-model.number="layer.angle" @change="commit" class="h-1 flex-1 accent-indigo-600" />
                    <span class="w-8 text-right font-mono text-[9px]">{{ layer.angle }}°</span>
                </div>
                <div v-for="(stop, sIdx) in layer.stops" :key="sIdx" class="flex items-center gap-1">
                    <input type="color" v-model="stop.color" @change="commit" class="h-5 w-6 cursor-pointer rounded border border-gray-300 bg-transparent p-0" />
                    <input type="range" min="0" max="100" v-model.number="stop.pos" @change="commit" class="h-1 flex-1 accent-indigo-600" />
                    <span class="w-7 text-right font-mono text-[9px]">{{ stop.pos }}%</span>
                </div>
            </div>
        </div>

        <!-- Clip / Origin / Blend -->
        <div class="grid grid-cols-3 gap-1 border-t border-gray-200 pt-1.5 dark:border-gray-700">
            <select :value="backgroundClip" data-bg-clip="true" @change="emit('updateStyle', 'background_clip', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 text-[9px] dark:border-gray-700 dark:bg-gray-800">
                <option value="">Clip</option>
                <option value="border-box">border-box</option>
                <option value="padding-box">padding-box</option>
                <option value="content-box">content-box</option>
                <option value="text">text</option>
            </select>
            <select :value="backgroundOrigin" data-bg-origin="true" @change="emit('updateStyle', 'background_origin', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 text-[9px] dark:border-gray-700 dark:bg-gray-800">
                <option value="">Origin</option>
                <option value="border-box">border-box</option>
                <option value="padding-box">padding-box</option>
                <option value="content-box">content-box</option>
            </select>
            <select :value="backgroundBlendMode" data-bg-blend="true" @change="emit('updateStyle', 'background_blend_mode', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 text-[9px] dark:border-gray-700 dark:bg-gray-800">
                <option value="">Blend</option>
                <option value="normal">normal</option>
                <option value="multiply">multiply</option>
                <option value="screen">screen</option>
                <option value="overlay">overlay</option>
                <option value="darken">darken</option>
                <option value="lighten">lighten</option>
            </select>
        </div>
    </div>
</template>
