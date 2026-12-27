<script setup lang="ts">
import { computed, ref } from 'vue';

const props = defineProps<{
    modelValue: string;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const x = ref(0);
const y = ref(8);
const blur = ref(20);
const spread = ref(0);
const color = ref('#000000');
const inset = ref(false);

const customShadow = computed(() => {
    const prefix = inset.value ? 'inset ' : '';
    return `${prefix}${x.value}px ${y.value}px ${blur.value}px ${spread.value}px ${color.value}`;
});

function applyCustom(): void {
    emit('update:modelValue', customShadow.value);
}
</script>

<template>
    <div class="space-y-2 rounded-lg border border-gray-200 p-2 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">Box Shadow</span>
            <button v-if="modelValue" type="button" @click="emit('update:modelValue', '')" class="text-[10px] text-gray-400 hover:text-red-500">Reset</button>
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

        <div class="grid grid-cols-4 gap-1">
            <input type="number" v-model.number="x" @change="applyCustom" placeholder="X" aria-label="Shadow X offset" class="w-full rounded border border-gray-300 px-1 py-0.5 text-center text-[10px] dark:border-gray-700 dark:bg-gray-800" />
            <input type="number" v-model.number="y" @change="applyCustom" placeholder="Y" aria-label="Shadow Y offset" class="w-full rounded border border-gray-300 px-1 py-0.5 text-center text-[10px] dark:border-gray-700 dark:bg-gray-800" />
            <input type="number" min="0" v-model.number="blur" @change="applyCustom" placeholder="Blur" aria-label="Shadow blur" class="w-full rounded border border-gray-300 px-1 py-0.5 text-center text-[10px] dark:border-gray-700 dark:bg-gray-800" />
            <input type="number" v-model.number="spread" @change="applyCustom" placeholder="Spread" aria-label="Shadow spread" class="w-full rounded border border-gray-300 px-1 py-0.5 text-center text-[10px] dark:border-gray-700 dark:bg-gray-800" />
        </div>

        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5">
                <input type="color" v-model="color" @change="applyCustom" aria-label="Shadow color" class="h-6 w-7 cursor-pointer rounded border border-gray-300 bg-transparent p-0" />
                <label class="flex items-center gap-1 text-[10px] text-gray-600 dark:text-gray-300">
                    <input type="checkbox" v-model="inset" @change="applyCustom" />
                    Inset
                </label>
            </div>
            <button type="button" @click="applyCustom" class="rounded bg-primary-600 px-2 py-0.5 text-[10px] font-semibold text-white">Apply</button>
        </div>
    </div>
</template>
