<script setup lang="ts">
import { computed, ref } from 'vue';

const props = defineProps<{
    modelValue: string;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const type = ref<'linear' | 'radial'>('linear');
const angle = ref(135);
const stops = ref<Array<{ color: string; pos: number }>>([
    { color: '#111827', pos: 0 },
    { color: '#4f46e5', pos: 100 },
]);

const builtGradient = computed(() => {
    const stopList = stops.value.map((s) => `${s.color} ${s.pos}%`).join(', ');
    return type.value === 'linear'
        ? `linear-gradient(${angle.value}deg, ${stopList})`
        : `radial-gradient(circle, ${stopList})`;
});

function apply(): void {
    emit('update:modelValue', builtGradient.value);
}

function addStop(): void {
    if (stops.value.length >= 5) return;
    stops.value.push({ color: '#06b6d4', pos: 50 });
    apply();
}

function removeStop(index: number): void {
    if (stops.value.length <= 2) return;
    stops.value.splice(index, 1);
    apply();
}
</script>

<template>
    <div class="space-y-2 rounded-lg border border-gray-200 p-2 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">Gradient Builder</span>
            <button
                v-if="modelValue"
                type="button"
                @click="emit('update:modelValue', '')"
                class="text-[10px] text-gray-400 hover:text-red-500"
            >
                Clear
            </button>
        </div>

        <div
            class="h-8 w-full rounded-md border border-gray-200 dark:border-gray-700"
            :style="{ backgroundImage: modelValue || builtGradient }"
        ></div>

        <div class="grid grid-cols-2 gap-1.5">
            <select v-model="type" @change="apply" aria-label="Gradient type" class="rounded border border-gray-300 px-1.5 py-1 text-[10px] dark:border-gray-700 dark:bg-gray-800">
                <option value="linear">Linear</option>
                <option value="radial">Radial</option>
            </select>
            <div v-if="type === 'linear'" class="flex items-center gap-1">
                <input type="number" min="0" max="360" v-model.number="angle" @change="apply" aria-label="Gradient angle" class="w-full rounded border border-gray-300 px-1.5 py-1 text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                <span class="text-[10px] text-gray-400">deg</span>
            </div>
        </div>

        <div class="space-y-1">
            <div v-for="(stop, idx) in stops" :key="idx" class="flex items-center gap-1.5">
                <input type="color" v-model="stop.color" @change="apply" :aria-label="`Color stop ${idx + 1}`" class="h-6 w-7 cursor-pointer rounded border border-gray-300 bg-transparent p-0" />
                <input type="number" min="0" max="100" v-model.number="stop.pos" @change="apply" :aria-label="`Stop ${idx + 1} position`" class="w-16 rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800" />
                <span class="text-[10px] text-gray-400">%</span>
                <button v-if="stops.length > 2" type="button" @click="removeStop(idx)" class="ml-auto text-xs text-gray-400 hover:text-red-500" aria-label="Remove color stop">&times;</button>
            </div>
        </div>

        <div class="flex items-center justify-between pt-1">
            <button type="button" @click="addStop" :disabled="stops.length >= 5" class="text-[10px] font-medium text-primary-600 hover:underline disabled:opacity-40">+ Add stop</button>
            <button type="button" @click="apply" class="rounded bg-primary-600 px-2 py-0.5 text-[10px] font-semibold text-white">Apply</button>
        </div>
    </div>
</template>
