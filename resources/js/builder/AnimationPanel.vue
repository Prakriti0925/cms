<script setup lang="ts">
import { computed } from 'vue';
import { ANIMATION_PRESETS, type AnimationPreset } from './animationEngine';
import type { Breakpoint, StyleState } from './types';
import { resolveStyleValue } from './responsiveStyle';

const props = defineProps<{
    styleObj: Record<string, any>;
    breakpoint: Breakpoint;
    styleState: StyleState;
    readOnly?: boolean;
}>();

const emit = defineEmits<{
    (e: 'updateStyle', prop: string, value: string): void;
    (e: 'updateStylesBatch', entries: Record<string, string>): void;
}>();

const val = (prop: string) => resolveStyleValue(props.styleObj, prop, props.breakpoint, props.styleState).value;

const activeName = computed(() => val('animation_name') || 'none');
const activePlayState = computed(() => val('animation_play_state') || 'running');

function applyPreset(p: AnimationPreset): void {
    if (props.readOnly) return;
    if (p.id === 'none') {
        emit('updateStylesBatch', {
            animation_name: 'none',
            animation_duration: '',
            animation_delay: '',
        });
        return;
    }
    emit('updateStylesBatch', {
        animation_name: p.animation_name,
        animation_duration: p.animation_duration,
        animation_timing_function: p.animation_timing_function,
        animation_fill_mode: p.animation_fill_mode,
        animation_iteration_count: p.animation_iteration_count,
        animation_play_state: 'running',
    });
}
</script>

<template>
    <div class="space-y-2 rounded-lg border border-gray-200 p-2 text-[10px] dark:border-gray-700" data-animation-panel="true">
        <div class="flex items-center justify-between">
            <span class="font-bold uppercase tracking-wider text-gray-500">CSS Animation</span>
            <button
                v-if="activeName !== 'none'"
                type="button"
                :disabled="readOnly"
                data-anim-play-toggle="true"
                @click="emit('updateStyle', 'animation_play_state', activePlayState === 'paused' ? 'running' : 'paused')"
                class="rounded bg-gray-100 px-1.5 py-0.5 text-[9px] font-semibold text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200"
            >
                {{ activePlayState === 'paused' ? '▶ Play' : '⏸ Pause' }}
            </button>
        </div>

        <div class="grid grid-cols-3 gap-1">
            <button
                v-for="p in ANIMATION_PRESETS"
                :key="p.id"
                type="button"
                :disabled="readOnly"
                :data-anim-preset="p.id"
                @click="applyPreset(p)"
                :class="activeName === p.animation_name ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300'"
                class="rounded py-1 text-[9px] font-semibold"
            >
                {{ p.label }}
            </button>
        </div>

        <div v-if="activeName !== 'none'" class="grid grid-cols-2 gap-1.5 border-t border-gray-200 pt-1.5 dark:border-gray-700">
            <label class="flex flex-col gap-0.5 text-[9px] text-gray-500">
                Duration
                <input type="text" :disabled="readOnly" :value="val('animation_duration') || '600ms'" data-anim-duration="true" @change="emit('updateStyle', 'animation_duration', ($event.target as HTMLInputElement).value.trim())" class="rounded border border-gray-300 px-1.5 py-0.5 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800" />
            </label>
            <label class="flex flex-col gap-0.5 text-[9px] text-gray-500">
                Delay
                <input type="text" :disabled="readOnly" :value="val('animation_delay') || '0ms'" data-anim-delay="true" @change="emit('updateStyle', 'animation_delay', ($event.target as HTMLInputElement).value.trim())" class="rounded border border-gray-300 px-1.5 py-0.5 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800" />
            </label>
            <label class="flex flex-col gap-0.5 text-[9px] text-gray-500">
                Easing
                <select :disabled="readOnly" :value="val('animation_timing_function') || 'ease-out'" data-anim-easing="true" @change="emit('updateStyle', 'animation_timing_function', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800">
                    <option value="ease">ease</option>
                    <option value="ease-in">ease-in</option>
                    <option value="ease-out">ease-out</option>
                    <option value="ease-in-out">ease-in-out</option>
                    <option value="linear">linear</option>
                </select>
            </label>
            <label class="flex flex-col gap-0.5 text-[9px] text-gray-500">
                Iterations
                <select :disabled="readOnly" :value="val('animation_iteration_count') || '1'" data-anim-iterations="true" @change="emit('updateStyle', 'animation_iteration_count', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800">
                    <option value="1">1 (Once)</option>
                    <option value="2">2</option>
                    <option value="3">3</option>
                    <option value="infinite">Infinite</option>
                </select>
            </label>
            <label class="flex flex-col gap-0.5 text-[9px] text-gray-500">
                Direction
                <select :disabled="readOnly" :value="val('animation_direction') || 'normal'" data-anim-direction="true" @change="emit('updateStyle', 'animation_direction', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800">
                    <option value="normal">Normal</option>
                    <option value="reverse">Reverse</option>
                    <option value="alternate">Alternate</option>
                    <option value="alternate-reverse">Alt Reverse</option>
                </select>
            </label>
            <label class="flex flex-col gap-0.5 text-[9px] text-gray-500">
                Fill Mode
                <select :disabled="readOnly" :value="val('animation_fill_mode') || 'both'" data-anim-fill="true" @change="emit('updateStyle', 'animation_fill_mode', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800">
                    <option value="both">Both</option>
                    <option value="forwards">Forwards</option>
                    <option value="backwards">Backwards</option>
                    <option value="none">None</option>
                </select>
            </label>
        </div>
        <p class="text-[9px] text-gray-400">Automatically respects <code>prefers-reduced-motion</code> on published pages.</p>
    </div>
</template>
