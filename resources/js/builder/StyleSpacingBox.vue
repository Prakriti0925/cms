<script setup lang="ts">
import { ref } from 'vue';

const props = defineProps<{
    getVal: (prop: string) => string;
    hasExplicit: (prop: string) => boolean;
}>();

const emit = defineEmits<{
    (e: 'updateStyle', prop: string, value: string): void;
}>();

const linkedPadding = ref(true);
const linkedMargin = ref(true);
const unit = ref<'px' | 'rem' | 'em' | '%'>('px');

function withUnit(raw: string): string {
    const trimmed = raw.trim();
    if (trimmed === '' || trimmed === 'auto') return trimmed;
    if (/^-?[0-9.]+$/.test(trimmed)) return `${trimmed}${unit.value}`;
    return trimmed;
}

function setAll(kind: 'padding' | 'margin', raw: string): void {
    const formatted = withUnit(raw);
    emit('updateStyle', kind, formatted);
    for (const side of ['top', 'right', 'bottom', 'left']) {
        emit('updateStyle', `${kind}_${side}`, '');
    }
}

function setSide(kind: 'padding' | 'margin', side: 'top' | 'right' | 'bottom' | 'left', raw: string): void {
    emit('updateStyle', `${kind}_${side}`, withUnit(raw));
}

function resetKind(kind: 'padding' | 'margin'): void {
    emit('updateStyle', kind, '');
    for (const side of ['top', 'right', 'bottom', 'left']) {
        emit('updateStyle', `${kind}_${side}`, '');
    }
}
</script>

<template>
    <div class="space-y-2.5 text-[11px]">
        <div class="flex items-center justify-between gap-2">
            <span class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">Box Model</span>
            <select
                v-model="unit"
                aria-label="Spacing unit"
                class="rounded border border-gray-300 px-1.5 py-0.5 text-[10px] dark:border-gray-700 dark:bg-gray-800"
            >
                <option value="px">px</option>
                <option value="rem">rem</option>
                <option value="em">em</option>
                <option value="%">%</option>
            </select>
        </div>

        <!-- Visual Margin -> Padding -> Content Box -->
        <div class="rounded-lg border border-dashed border-amber-400/60 bg-amber-50/40 p-2 dark:border-amber-500/40 dark:bg-amber-950/20">
            <div class="mb-1.5 flex items-center justify-between">
                <span class="text-[9px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300">Margin</span>
                <div class="flex items-center gap-1.5">
                    <button type="button" @click="linkedMargin = !linkedMargin" class="text-[9px] font-medium text-gray-500 hover:text-gray-900 dark:hover:text-white">
                        {{ linkedMargin ? 'Linked' : '4-Side' }}
                    </button>
                    <button type="button" @click="resetKind('margin')" class="text-[9px] text-gray-400 hover:text-red-500">Reset</button>
                </div>
            </div>

            <input
                v-if="linkedMargin"
                type="text"
                :value="getVal('margin')"
                @change="setAll('margin', ($event.target as HTMLInputElement).value)"
                placeholder="All sides (e.g. 16px)"
                aria-label="Margin all sides"
                class="mb-2 w-full rounded border border-gray-300 bg-white px-2 py-1 text-center text-[10px] dark:border-gray-700 dark:bg-gray-900"
            />
            <div v-else class="mb-2 grid grid-cols-4 gap-1">
                <input
                    v-for="side in (['top', 'right', 'bottom', 'left'] as const)"
                    :key="`m-${side}`"
                    type="text"
                    :value="getVal(`margin_${side}`)"
                    @change="setSide('margin', side, ($event.target as HTMLInputElement).value)"
                    :placeholder="side[0].toUpperCase()"
                    :aria-label="`Margin ${side}`"
                    class="w-full rounded border border-gray-300 bg-white px-1 py-1 text-center text-[10px] dark:border-gray-700 dark:bg-gray-900"
                />
            </div>

            <!-- Inner Padding Box -->
            <div class="rounded-md border border-emerald-400/60 bg-emerald-50/50 p-2 dark:border-emerald-500/40 dark:bg-emerald-950/20">
                <div class="mb-1.5 flex items-center justify-between">
                    <span class="text-[9px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Padding</span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="linkedPadding = !linkedPadding" class="text-[9px] font-medium text-gray-500 hover:text-gray-900 dark:hover:text-white">
                            {{ linkedPadding ? 'Linked' : '4-Side' }}
                        </button>
                        <button type="button" @click="resetKind('padding')" class="text-[9px] text-gray-400 hover:text-red-500">Reset</button>
                    </div>
                </div>

                <input
                    v-if="linkedPadding"
                    type="text"
                    :value="getVal('padding')"
                    @change="setAll('padding', ($event.target as HTMLInputElement).value)"
                    placeholder="All sides (e.g. 24px)"
                    aria-label="Padding all sides"
                    class="w-full rounded border border-gray-300 bg-white px-2 py-1 text-center text-[10px] dark:border-gray-700 dark:bg-gray-900"
                />
                <div v-else class="grid grid-cols-4 gap-1">
                    <input
                        v-for="side in (['top', 'right', 'bottom', 'left'] as const)"
                        :key="`p-${side}`"
                        type="text"
                        :value="getVal(`padding_${side}`)"
                        @change="setSide('padding', side, ($event.target as HTMLInputElement).value)"
                        :placeholder="side[0].toUpperCase()"
                        :aria-label="`Padding ${side}`"
                        class="w-full rounded border border-gray-300 bg-white px-1 py-1 text-center text-[10px] dark:border-gray-700 dark:bg-gray-900"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
