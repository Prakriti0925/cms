<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import {
    GRID_AREA_PRESETS,
    addGridTrack,
    parseGridTracks,
    removeGridTrack,
    serializeGridTracks,
    updateGridTrack,
    validateGridTemplateAreas,
} from './gridTrackEngine';

const props = defineProps<{
    gridColumns: string;
    gridRows: string;
    gridAutoFlow: string;
    gridAutoColumns: string;
    gridAutoRows: string;
    gridTemplateAreas: string;
    justifyItems: string;
    placeItems: string;
    placeContent: string;
    readOnly?: boolean;
}>();

const emit = defineEmits<{
    (e: 'updateStyle', prop: string, value: string): void;
}>();

const colTracks = computed(() => parseGridTracks(props.gridColumns));
const areaDraft = ref(props.gridTemplateAreas);
const areaError = ref(false);

watch(() => props.gridTemplateAreas, (next) => {
    areaDraft.value = next;
    areaError.value = false;
});

function commitCols(next: string[]): void {
    if (props.readOnly) return;
    emit('updateStyle', 'grid_columns', serializeGridTracks(next));
}

function commitAreas(): void {
    if (props.readOnly) return;
    const trimmed = areaDraft.value.trim();
    if (!trimmed) {
        areaError.value = false;
        emit('updateStyle', 'grid_template_areas', '');
        return;
    }
    if (!validateGridTemplateAreas(trimmed)) {
        areaError.value = true;
        return;
    }
    areaError.value = false;
    emit('updateStyle', 'grid_template_areas', trimmed);
}
</script>

<template>
    <div class="space-y-2 rounded-lg border border-gray-200 p-2 text-[10px] dark:border-gray-700" data-grid-track-designer="true">
        <div class="flex items-center justify-between">
            <span class="font-bold uppercase tracking-wider text-gray-500">Grid Tracks ({{ colTracks.length }} cols)</span>
            <button
                v-if="colTracks.length < 6"
                type="button"
                :disabled="readOnly"
                data-grid-add-col="true"
                @click="commitCols(addGridTrack(colTracks, '1fr'))"
                class="font-semibold text-indigo-600 hover:underline"
            >
                + Col
            </button>
        </div>

        <div class="space-y-1">
            <div v-for="(trk, idx) in colTracks" :key="idx" class="flex items-center gap-1" data-grid-track-row="true">
                <span class="w-4 text-center font-mono text-[9px] text-gray-400">{{ idx + 1 }}</span>
                <input
                    type="text"
                    :disabled="readOnly"
                    :value="trk"
                    :data-grid-track-input="idx"
                    @change="commitCols(updateGridTrack(colTracks, idx, ($event.target as HTMLInputElement).value))"
                    class="flex-1 rounded border border-gray-300 px-1.5 py-0.5 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800"
                />
                <button
                    v-if="colTracks.length > 1"
                    type="button"
                    :disabled="readOnly"
                    :data-grid-remove-col="idx"
                    @click="commitCols(removeGridTrack(colTracks, idx))"
                    class="px-1 text-red-500"
                    title="Remove column track"
                >
                    &times;
                </button>
            </div>
        </div>

        <!-- Auto Flow, Justify Items, Place Items, Place Content -->
        <div class="grid grid-cols-2 gap-1 border-t border-gray-200 pt-1.5 dark:border-gray-700">
            <select :disabled="readOnly" :value="gridAutoFlow" data-grid-auto-flow="true" @change="emit('updateStyle', 'grid_auto_flow', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 dark:border-gray-700 dark:bg-gray-800">
                <option value="">Auto Flow</option>
                <option value="row">Row</option>
                <option value="column">Column</option>
                <option value="dense">Dense</option>
                <option value="row dense">Row Dense</option>
                <option value="column dense">Col Dense</option>
            </select>
            <select :disabled="readOnly" :value="justifyItems" data-grid-justify-items="true" @change="emit('updateStyle', 'justify_items', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 dark:border-gray-700 dark:bg-gray-800">
                <option value="">Justify Items</option>
                <option value="stretch">Stretch</option>
                <option value="start">Start</option>
                <option value="center">Center</option>
                <option value="end">End</option>
            </select>
            <select :disabled="readOnly" :value="placeItems" data-grid-place-items="true" @change="emit('updateStyle', 'place_items', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 dark:border-gray-700 dark:bg-gray-800">
                <option value="">Place Items</option>
                <option value="stretch">Stretch</option>
                <option value="start">Start</option>
                <option value="center">Center</option>
                <option value="end">End</option>
            </select>
            <select :disabled="readOnly" :value="placeContent" data-grid-place-content="true" @change="emit('updateStyle', 'place_content', ($event.target as HTMLSelectElement).value)" class="rounded border border-gray-300 px-1 py-0.5 dark:border-gray-700 dark:bg-gray-800">
                <option value="">Place Content</option>
                <option value="stretch">Stretch</option>
                <option value="start">Start</option>
                <option value="center">Center</option>
                <option value="end">End</option>
                <option value="space-between">Between</option>
            </select>
        </div>

        <!-- Named Grid Areas -->
        <div class="space-y-1 border-t border-gray-200 pt-1.5 dark:border-gray-700">
            <span class="font-bold uppercase text-gray-500">Named Grid Areas</span>
            <div class="flex flex-wrap gap-1">
                <button
                    v-for="p in GRID_AREA_PRESETS"
                    :key="p.label"
                    type="button"
                    :disabled="readOnly"
                    :data-grid-area-preset="p.label"
                    @click="areaDraft = p.areas; commitAreas()"
                    class="rounded border border-gray-200 px-1.5 py-0.5 text-[9px] font-medium hover:bg-indigo-50 dark:border-gray-700"
                >
                    {{ p.label }}
                </button>
            </div>
            <input
                type="text"
                :disabled="readOnly"
                v-model="areaDraft"
                data-grid-areas-input="true"
                placeholder='"header header" "sidebar main"'
                @change="commitAreas"
                :class="areaError ? 'border-red-500' : 'border-gray-300 dark:border-gray-700'"
                class="w-full rounded border px-1.5 py-0.5 font-mono text-[9px] dark:bg-gray-800"
            />
        </div>
    </div>
</template>
