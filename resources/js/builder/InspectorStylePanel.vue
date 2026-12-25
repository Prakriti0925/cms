<script setup lang="ts">
import { computed, ref } from 'vue';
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
}>();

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

const currentStyles = computed<Record<string, string>>(() => {
    const style = (props.block.data?.style ?? {}) as Record<string, any>;
    return (style?.[props.breakpoint]?.[props.styleState] ?? {}) as Record<string, string>;
});

function val(prop: string): string {
    return String(currentStyles.value[prop] ?? '');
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
            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Style</p>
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
                            <option value="400">Regular</option>
                            <option value="500">Medium</option>
                            <option value="600">Semibold</option>
                            <option value="700">Bold</option>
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
                    <input v-model="newClass" type="text" placeholder="Attach class..." @keyup.enter="addClass" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                    <button type="button" @click="addClass" class="shrink-0 rounded bg-primary-600 px-2 py-1 text-[10px] font-semibold text-white">+</button>
                </div>
            </div>

            <!-- 1. Layout -->
            <details open class="rounded border border-gray-200 p-2 dark:border-gray-700">
                <summary class="cursor-pointer font-semibold">Layout</summary>
                <div class="mt-2 space-y-2">
                    <div class="grid grid-cols-4 gap-1">
                        <button
                            v-for="d in ['block', 'flex', 'grid', 'none']"
                            :key="d"
                            type="button"
                            @click="setProp('display', d)"
                            :class="val('display') === d ? 'border-primary-600 bg-primary-600 font-semibold text-white' : 'border-gray-200 dark:border-gray-700'"
                            class="rounded border py-1 text-center text-[10px] capitalize"
                        >{{ d }}</button>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5">
                        <input type="text" :value="val('gap')" @change="setProp('gap', ($event.target as HTMLInputElement).value)" placeholder="Gap (1rem)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                        <select :value="val('flex_direction')" @change="setProp('flex_direction', ($event.target as HTMLSelectElement).value)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800">
                            <option value="">Direction</option>
                            <option value="row">Row</option>
                            <option value="column">Column</option>
                        </select>
                    </div>
                </div>
            </details>

            <!-- 2. Spacing -->
            <details class="rounded border border-gray-200 p-2 dark:border-gray-700">
                <summary class="cursor-pointer font-semibold">Spacing</summary>
                <div class="mt-2 grid grid-cols-2 gap-1.5">
                    <input type="text" :value="val('padding')" @change="setProp('padding', ($event.target as HTMLInputElement).value)" placeholder="Padding (1rem)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                    <input type="text" :value="val('margin')" @change="setProp('margin', ($event.target as HTMLInputElement).value)" placeholder="Margin (0 auto)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                </div>
            </details>

            <!-- 3. Size -->
            <details class="rounded border border-gray-200 p-2 dark:border-gray-700">
                <summary class="cursor-pointer font-semibold">Size</summary>
                <div class="mt-2 grid grid-cols-2 gap-1.5">
                    <input type="text" :value="val('width')" @change="setProp('width', ($event.target as HTMLInputElement).value)" placeholder="Width (100%)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                    <input type="text" :value="val('height')" @change="setProp('height', ($event.target as HTMLInputElement).value)" placeholder="Height (auto)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                    <input type="text" :value="val('min_width')" @change="setProp('min_width', ($event.target as HTMLInputElement).value)" placeholder="Min width" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                    <select :value="val('overflow')" @change="setProp('overflow', ($event.target as HTMLSelectElement).value)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800">
                        <option value="">Overflow</option>
                        <option value="visible">Visible</option>
                        <option value="hidden">Hidden</option>
                        <option value="auto">Auto</option>
                    </select>
                </div>
            </details>

            <!-- 4. Position -->
            <details class="rounded border border-gray-200 p-2 dark:border-gray-700">
                <summary class="cursor-pointer font-semibold">Position</summary>
                <div class="mt-2 grid grid-cols-2 gap-1.5">
                    <select :value="val('position')" @change="setProp('position', ($event.target as HTMLSelectElement).value)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800">
                        <option value="">Position</option>
                        <option value="static">Static</option>
                        <option value="relative">Relative</option>
                        <option value="absolute">Absolute</option>
                        <option value="sticky">Sticky</option>
                    </select>
                    <input type="number" :value="val('z_index')" @change="setProp('z_index', ($event.target as HTMLInputElement).value)" placeholder="z-index" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                </div>
            </details>

            <!-- 5. Typography -->
            <details class="rounded border border-gray-200 p-2 dark:border-gray-700">
                <summary class="cursor-pointer font-semibold">Typography</summary>
                <div class="mt-2 space-y-2">
                    <div class="grid grid-cols-2 gap-1.5">
                        <input type="text" :value="val('font_size')" @change="setProp('font_size', ($event.target as HTMLInputElement).value)" placeholder="Size (1rem)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
                        <select :value="val('font_weight')" @change="setProp('font_weight', ($event.target as HTMLSelectElement).value)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800">
                            <option value="">Weight</option>
                            <option value="400">Regular</option>
                            <option value="500">Medium</option>
                            <option value="600">Semibold</option>
                            <option value="700">Bold</option>
                        </select>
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
                    <input type="text" :value="val('background')" @change="setProp('background', ($event.target as HTMLInputElement).value)" placeholder="Background (#ffffff)" class="w-full rounded border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800" />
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

            <!-- 9. Custom CSS (Admin Only) -->
            <details v-if="canManageCustomCode" class="rounded border border-gray-200 p-2 dark:border-gray-700">
                <summary class="cursor-pointer font-semibold">Custom CSS (Scoped)</summary>
                <textarea
                    rows="3"
                    :value="String(block.data?.custom_css ?? '')"
                    @change="emit('updateCustomCss', ($event.target as HTMLTextAreaElement).value)"
                    placeholder="border: 1px solid #e2e8f0;"
                    class="mt-2 w-full rounded border border-gray-300 px-2 py-1 font-mono text-[11px] dark:border-gray-700 dark:bg-gray-800"
                ></textarea>
            </details>
        </div>
    </div>
</template>
