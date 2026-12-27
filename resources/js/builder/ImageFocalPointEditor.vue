<script setup lang="ts">
import { computed, ref } from 'vue';
import type { Breakpoint, StyleState } from './types';
import { resolveStyleValue } from './responsiveStyle';

const props = defineProps<{
    imageUrl?: string;
    styleObj: Record<string, any>;
    breakpoint: Breakpoint;
    styleState: StyleState;
    readOnly: boolean;
}>();

const emit = defineEmits<{
    (e: 'update', value: string): void;
}>();

const presets: Array<{ label: string; value: string }> = [
    { label: 'Top Left', value: '0% 0%' },
    { label: 'Top Center', value: '50% 0%' },
    { label: 'Top Right', value: '100% 0%' },
    { label: 'Center Left', value: '0% 50%' },
    { label: 'Center', value: '50% 50%' },
    { label: 'Center Right', value: '100% 50%' },
    { label: 'Bottom Left', value: '0% 100%' },
    { label: 'Bottom Center', value: '50% 100%' },
    { label: 'Bottom Right', value: '100% 100%' },
];

const currentValue = computed(() => resolveStyleValue(props.styleObj, 'object_position', props.breakpoint, props.styleState).value || '50% 50%');

const coords = computed<{ x: number; y: number }>(() => {
    const m = currentValue.value.match(/^(\d{1,3})%\s+(\d{1,3})%$/);
    if (m) {
        return {
            x: Math.min(100, Math.max(0, Number(m[1]))),
            y: Math.min(100, Math.max(0, Number(m[2]))),
        };
    }
    return { x: 50, y: 50 };
});

const dragging = ref(false);

function setCoords(x: number, y: number): void {
    if (props.readOnly) return;
    const cx = Math.min(100, Math.max(0, Math.round(x)));
    const cy = Math.min(100, Math.max(0, Math.round(y)));
    emit('update', `${cx}% ${cy}%`);
}

function updateFromPointer(event: PointerEvent): void {
    const el = event.currentTarget as HTMLElement | null;
    if (!el || props.readOnly) return;
    const rect = el.getBoundingClientRect();
    const x = ((event.clientX - rect.left) / Math.max(1, rect.width)) * 100;
    const y = ((event.clientY - rect.top) / Math.max(1, rect.height)) * 100;
    setCoords(x, y);
}
</script>

<template>
    <div class="space-y-2 rounded-lg border border-gray-200 p-2 text-[11px] dark:border-gray-700" data-focal-point-editor="true">
        <div class="flex items-center justify-between">
            <span class="font-bold uppercase tracking-wider text-gray-500">Image Focal Point</span>
            <button
                v-if="!readOnly"
                type="button"
                @click="emit('update', '50% 50%')"
                class="text-[10px] font-semibold text-indigo-600 hover:underline dark:text-indigo-400"
            >
                Reset
            </button>
        </div>

        <div
            class="relative h-28 w-full cursor-crosshair overflow-hidden rounded-md border border-gray-300 bg-gray-100 dark:border-gray-600 dark:bg-gray-800"
            @pointerdown="dragging = true; updateFromPointer($event)"
            @pointermove="dragging && updateFromPointer($event)"
            @pointerup="dragging = false"
            @pointerleave="dragging = false"
        >
            <img
                v-if="imageUrl"
                :src="imageUrl"
                alt=""
                class="h-full w-full select-none object-cover pointer-events-none"
                :style="{ objectPosition: currentValue }"
            />
            <span
                class="pointer-events-none absolute h-4 w-4 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-indigo-600 shadow"
                :style="{ left: `${coords.x}%`, top: `${coords.y}%` }"
            ></span>
        </div>

        <div class="grid grid-cols-3 gap-1" role="group" aria-label="Focal point presets">
            <button
                v-for="preset in presets"
                :key="preset.value"
                type="button"
                :disabled="readOnly"
                :aria-label="preset.label"
                :aria-pressed="currentValue === preset.value"
                :data-focal-preset="preset.value"
                @click="emit('update', preset.value)"
                :class="currentValue === preset.value
                    ? 'border-indigo-600 bg-indigo-600 text-white'
                    : 'border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200'"
                class="rounded border py-1 text-[9px] font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
                {{ preset.label.replace('Center ', '').replace(' Center', '') }}
            </button>
        </div>

        <div class="grid grid-cols-2 gap-1.5">
            <div>
                <label class="mb-0.5 block text-[9px] text-gray-500">Horizontal (%)</label>
                <input
                    type="number"
                    min="0"
                    max="100"
                    :disabled="readOnly"
                    :value="coords.x"
                    aria-label="Focal point horizontal percent"
                    @change="setCoords(Number(($event.target as HTMLInputElement).value), coords.y)"
                    class="w-full rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800"
                />
            </div>
            <div>
                <label class="mb-0.5 block text-[9px] text-gray-500">Vertical (%)</label>
                <input
                    type="number"
                    min="0"
                    max="100"
                    :disabled="readOnly"
                    :value="coords.y"
                    aria-label="Focal point vertical percent"
                    @change="setCoords(coords.x, Number(($event.target as HTMLInputElement).value))"
                    class="w-full rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800"
                />
            </div>
        </div>
    </div>
</template>
