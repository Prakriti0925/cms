<script setup lang="ts">
import { reactive } from 'vue';
import { getChildLists, isContainerBlock } from './tree';
import type { BlockNode } from './types';

defineOptions({ name: 'OutlineTree' });

const props = withDefaults(
    defineProps<{
        blocks: BlockNode[];
        selectedId: string | null;
        readOnly: boolean;
        depth?: number;
        dragId?: string | null;
        dragOverId?: string | null;
        dragOverMode?: 'before' | 'inside' | null;
    }>(),
    {
        depth: 0,
        dragId: null,
        dragOverId: null,
        dragOverMode: null,
    },
);

const emit = defineEmits<{
    (e: 'select', blockId: string): void;
    (e: 'delete', blockId: string): void;
    (e: 'dragStart', event: DragEvent, blockId: string): void;
    (e: 'dragOver', blockId: string, mode: 'before' | 'inside'): void;
    (e: 'drop', blockId: string, mode: 'before' | 'inside'): void;
    (e: 'dropRoot'): void;
    (e: 'dragEnd'): void;
}>();

const collapsed = reactive<Record<string, boolean>>({});

function childBlocksOf(block: BlockNode): BlockNode[] {
    const lists = getChildLists(block);
    const out: BlockNode[] = [];
    for (const list of lists) {
        for (const item of list) {
            out.push(item);
        }
    }
    return out;
}

function toggleCollapse(id: string): void {
    collapsed[id] = !collapsed[id];
}

function computeDropMode(event: DragEvent, blk: BlockNode): 'before' | 'inside' {
    if (!isContainerBlock(blk)) return 'before';
    const el = event.currentTarget as HTMLElement | null;
    if (!el) return 'inside';
    const rect = el.getBoundingClientRect();
    const offsetY = event.clientY - rect.top;
    // Top 30% reorders before the container; middle/bottom drops inside the container
    return offsetY < rect.height * 0.3 ? 'before' : 'inside';
}
</script>

<template>
    <div style="display: flex; flex-direction: column; gap: 0.3rem;">
        <div v-for="blk in blocks" :key="blk.id">
            <div
                :draggable="!readOnly"
                @dragstart.stop="emit('dragStart', $event, blk.id)"
                @dragover.prevent.stop="emit('dragOver', blk.id, computeDropMode($event, blk))"
                @drop.prevent.stop="emit('drop', blk.id, computeDropMode($event, blk))"
                @dragend.stop="emit('dragEnd')"
                @click="emit('select', blk.id)"
                :style="{
                    display: 'flex',
                    alignItems: 'center',
                    gap: '0.35rem',
                    padding: '0.4rem 0.55rem',
                    marginLeft: depth > 0 ? `${depth * 0.75}rem` : '0',
                    ...(selectedId === blk.id ? { background: '#4f46e5', color: '#fff', borderColor: '#4f46e5' } : {}),
                }"
                :class="[
                    'cursor-pointer rounded-lg border border-gray-200 text-xs font-medium dark:border-gray-700',
                    dragOverId === blk.id && dragOverMode === 'before' ? 'ring-2 ring-indigo-400' : '',
                    dragOverId === blk.id && dragOverMode === 'inside' ? 'ring-2 ring-emerald-400' : '',
                    dragId === blk.id ? 'opacity-50' : '',
                ]"
            >
                <button
                    v-if="childBlocksOf(blk).length > 0"
                    type="button"
                    draggable="false"
                    @dragstart.stop.prevent
                    @click.stop="toggleCollapse(blk.id)"
                    style="width: 14px; flex-shrink: 0; font-size: 0.65rem; line-height: 1;"
                    title="Expand / Collapse"
                    aria-label="Toggle children"
                >
                    {{ collapsed[blk.id] ? '▸' : '▾' }}
                </button>
                <span
                    style="cursor: grab; flex-shrink: 0; user-select: none;"
                    title="Drag to reorder or nest"
                >&#8942;&#8942;</span>

                <span class="flex-1 truncate capitalize">{{ blk.type.replace(/_/g, ' ') }}</span>
                <span v-if="childBlocksOf(blk).length > 0" class="text-[10px] opacity-70">({{ childBlocksOf(blk).length }})</span>

                <button
                    type="button"
                    draggable="false"
                    :disabled="readOnly"
                    @dragstart.stop.prevent
                    @click.stop="emit('delete', blk.id)"
                    class="px-1 font-bold disabled:opacity-30"
                    title="Delete block"
                    aria-label="Delete block"
                >&times;</button>
            </div>

            <OutlineTree
                v-if="childBlocksOf(blk).length > 0 && !collapsed[blk.id]"
                :blocks="childBlocksOf(blk)"
                :selected-id="selectedId"
                :read-only="readOnly"
                :depth="depth + 1"
                :drag-id="dragId"
                :drag-over-id="dragOverId"
                :drag-over-mode="dragOverMode"
                style="margin-top: 0.25rem;"
                @select="emit('select', $event)"
                @delete="emit('delete', $event)"
                @drag-start="(ev, id) => emit('dragStart', ev, id)"
                @drag-over="(id, mode) => emit('dragOver', id, mode)"
                @drop="(id, mode) => emit('drop', id, mode)"
                @drag-end="emit('dragEnd')"
            />
        </div>

        <div
            v-if="depth === 0 && dragId && !readOnly"
            @dragover.prevent
            @drop.prevent="emit('dropRoot')"
            class="mt-1 rounded-lg border border-dashed border-indigo-400 bg-indigo-50/50 py-1.5 text-center text-[10px] font-semibold text-indigo-600 dark:bg-indigo-950/30 dark:text-indigo-300"
        >
            Drop here to move to root
        </div>
    </div>
</template>
