<script setup lang="ts">
import { ref, watch } from 'vue';
import { parseTextShadows, serializeTextShadows, type TextShadowLayer } from './typographyEngine';

const props = defineProps<{
    fontStyle: string;
    fontStretch: string;
    fontOpticalSizing: string;
    textDecorationColor: string;
    textDecorationThickness: string;
    textUnderlineOffset: string;
    textIndent: string;
    wordBreak: string;
    overflowWrap: string;
    textOverflow: string;
    verticalAlign: string;
    textShadow: string;
}>();

const emit = defineEmits<{
    (e: 'updateStyle', prop: string, value: string): void;
}>();

function defaultTsLayer(): TextShadowLayer {
    return { x: 0, y: 2, blur: 4, color: '#000000', opacity: 0.3 };
}

const tsLayers = ref<TextShadowLayer[]>([]);

function hydrate(val: string): void {
    tsLayers.value = parseTextShadows(val);
}

hydrate(props.textShadow);
watch(() => props.textShadow, (next) => {
    const serialized = serializeTextShadows(tsLayers.value);
    if (next !== serialized) hydrate(next);
});

function commitTs(): void {
    emit('updateStyle', 'text_shadow', serializeTextShadows(tsLayers.value));
}

function addTsLayer(): void {
    if (tsLayers.value.length >= 5) return;
    tsLayers.value.push(defaultTsLayer());
    commitTs();
}

function removeTsLayer(idx: number): void {
    tsLayers.value.splice(idx, 1);
    commitTs();
}
</script>

<template>
    <div class="space-y-2 rounded-lg border border-gray-200 p-2 text-[10px] dark:border-gray-700" data-typo-advanced="true">
        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Advanced Typography</span>

        <!-- Font Style / Stretch / Optical Sizing -->
        <div class="grid grid-cols-3 gap-1">
            <select :value="fontStyle" data-typo-font-style="true" @change="emit('updateStyle', 'font_style', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 dark:border-gray-700 dark:bg-gray-800">
                <option value="">Style</option>
                <option value="normal">Normal</option>
                <option value="italic">Italic</option>
                <option value="oblique">Oblique</option>
            </select>
            <select :value="fontStretch" data-typo-font-stretch="true" @change="emit('updateStyle', 'font_stretch', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 dark:border-gray-700 dark:bg-gray-800">
                <option value="">Stretch</option>
                <option value="condensed">Condensed</option>
                <option value="normal">Normal</option>
                <option value="expanded">Expanded</option>
            </select>
            <select :value="fontOpticalSizing" data-typo-optical="true" @change="emit('updateStyle', 'font_optical_sizing', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 dark:border-gray-700 dark:bg-gray-800">
                <option value="">Optical</option>
                <option value="auto">Auto</option>
                <option value="none">None</option>
            </select>
        </div>

        <!-- Decoration Color / Thickness / Offset -->
        <div class="grid grid-cols-3 gap-1">
            <input type="color" :value="textDecorationColor || '#4f46e5'" @change="emit('updateStyle', 'text_decoration_color', ($event.target as HTMLInputElement).value)" title="Decoration color" class="h-6 w-full cursor-pointer rounded border border-gray-300 bg-transparent p-0" />
            <input type="text" :value="textDecorationThickness" placeholder="2px" data-typo-dec-thick="true" @change="emit('updateStyle', 'text_decoration_thickness', ($event.target as HTMLInputElement).value.trim())" title="Decoration thickness" class="rounded border border-gray-300 px-1 py-0.5 font-mono dark:border-gray-700 dark:bg-gray-800" />
            <input type="text" :value="textUnderlineOffset" placeholder="3px" data-typo-underline-offset="true" @change="emit('updateStyle', 'text_underline_offset', ($event.target as HTMLInputElement).value.trim())" title="Underline offset" class="rounded border border-gray-300 px-1 py-0.5 font-mono dark:border-gray-700 dark:bg-gray-800" />
        </div>

        <!-- Wrapping, Indent, Ellipsis, Vertical Align -->
        <div class="grid grid-cols-2 gap-1">
            <input type="text" :value="textIndent" placeholder="Indent (0px)" data-typo-indent="true" @change="emit('updateStyle', 'text_indent', ($event.target as HTMLInputElement).value.trim())" class="rounded border border-gray-300 px-1.5 py-0.5 font-mono dark:border-gray-700 dark:bg-gray-800" />
            <select :value="textOverflow" data-typo-overflow="true" @change="emit('updateStyle', 'text_overflow', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 dark:border-gray-700 dark:bg-gray-800">
                <option value="">Overflow</option>
                <option value="clip">Clip</option>
                <option value="ellipsis">Ellipsis</option>
            </select>
            <select :value="wordBreak" data-typo-word-break="true" @change="emit('updateStyle', 'word_break', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 dark:border-gray-700 dark:bg-gray-800">
                <option value="">Word Break</option>
                <option value="normal">Normal</option>
                <option value="break-word">Break Word</option>
                <option value="break-all">Break All</option>
                <option value="keep-all">Keep All</option>
            </select>
            <select :value="overflowWrap" data-typo-overflow-wrap="true" @change="emit('updateStyle', 'overflow_wrap', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 dark:border-gray-700 dark:bg-gray-800">
                <option value="">Wrap</option>
                <option value="normal">Normal</option>
                <option value="break-word">Break Word</option>
                <option value="anywhere">Anywhere</option>
            </select>
        </div>

        <!-- Multi-Layer Custom Text Shadow -->
        <div class="space-y-1.5 border-t border-gray-200 pt-1.5 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <span class="font-bold uppercase text-gray-500">Text Shadows ({{ tsLayers.length }})</span>
                <button v-if="tsLayers.length < 5" type="button" data-ts-add="true" @click="addTsLayer" class="font-semibold text-indigo-600 hover:underline">+ Layer</button>
            </div>
            <div v-for="(l, idx) in tsLayers" :key="idx" class="space-y-1 rounded border border-gray-200/80 p-1 dark:border-gray-700/80" data-ts-row="true">
                <div class="grid grid-cols-3 gap-1">
                    <input type="number" v-model.number="l.x" @change="commitTs" placeholder="X" class="rounded border border-gray-300 px-1 py-0.5 text-center dark:border-gray-700 dark:bg-gray-800" />
                    <input type="number" v-model.number="l.y" @change="commitTs" placeholder="Y" class="rounded border border-gray-300 px-1 py-0.5 text-center dark:border-gray-700 dark:bg-gray-800" />
                    <input type="number" min="0" v-model.number="l.blur" @change="commitTs" placeholder="Blur" class="rounded border border-gray-300 px-1 py-0.5 text-center dark:border-gray-700 dark:bg-gray-800" />
                </div>
                <div class="flex items-center gap-1">
                    <input type="color" v-model="l.color" @change="commitTs" class="h-5 w-6 cursor-pointer rounded border border-gray-300 bg-transparent p-0" />
                    <input type="range" min="0" max="1" step="0.05" v-model.number="l.opacity" @change="commitTs" class="h-1 flex-1 accent-indigo-600" />
                    <span class="w-7 text-right font-mono text-[9px] text-gray-500">{{ Math.round(l.opacity * 100) }}%</span>
                    <button type="button" @click="removeTsLayer(idx)" class="text-red-500">&times;</button>
                </div>
            </div>
        </div>
    </div>
</template>
