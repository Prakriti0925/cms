<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { getChildLists, isContainerBlock } from './tree';
import type { BlockNode } from './types';

defineOptions({ name: 'OutlineTree' });

const props = withDefaults(
    defineProps<{
        blocks: BlockNode[];
        selectedId: string | null;
        selectedIds?: string[];
        readOnly: boolean;
        depth?: number;
        dragId?: string | null;
        dragOverId?: string | null;
        dragOverMode?: 'before' | 'inside' | null;
        searchQuery?: string;
    }>(),
    {
        selectedIds: () => [],
        depth: 0,
        dragId: null,
        dragOverId: null,
        dragOverMode: null,
        searchQuery: '',
    },
);

const emit = defineEmits<{
    (e: 'select', blockId: string, event?: MouseEvent): void;
    (e: 'duplicate', blockId: string): void;
    (e: 'rename', blockId: string, label: string): void;
    (e: 'delete', blockId: string): void;
    (e: 'replace', blockId: string): void;
    (e: 'toggleHidden', blockId: string): void;
    (e: 'group', ids: string[]): void;
    (e: 'ungroup', blockId: string): void;
    (e: 'batchDuplicate', ids: string[]): void;
    (e: 'batchDelete', ids: string[]): void;
    (e: 'clearSelection'): void;
    (e: 'dragStart', event: DragEvent, blockId: string): void;
    (e: 'dragOver', blockId: string, mode: 'before' | 'inside'): void;
    (e: 'drop', blockId: string, mode: 'before' | 'inside'): void;
    (e: 'dropRoot'): void;
    (e: 'dragEnd'): void;
}>();

const collapsed = reactive<Record<string, boolean>>({});
const localSearch = ref('');
const renamingId = ref<string | null>(null);
const renameDraft = ref('');
const ctxMenu = ref<{ id: string; x: number; y: number } | null>(null);

function openContextMenu(event: MouseEvent, blk: BlockNode): void {
    if (props.readOnly || props.depth !== 0) return;
    ctxMenu.value = {
        id: blk.id,
        x: Math.min(event.clientX, window.innerWidth - 160),
        y: Math.min(event.clientY, window.innerHeight - 200),
    };
}

function closeContextMenu(): void {
    ctxMenu.value = null;
}

const activeQuery = computed(() => (props.depth === 0 ? localSearch.value : props.searchQuery).trim().toLowerCase());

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

function displayLabel(blk: BlockNode): string {
    const custom = typeof blk.data?._label === 'string' ? blk.data._label.trim() : '';
    return custom || blk.type.replace(/_/g, ' ');
}

function iconFor(type: string): string {
    if (type.includes('grid')) return '⊞';
    if (type.includes('flex')) return '⇄';
    if (type.includes('column')) return '◫';
    if (type.includes('heading')) return 'H';
    if (type.includes('button')) return '⬒';
    if (type.includes('image')) return '▣';
    if (type.includes('text') || type.includes('rich')) return '¶';
    return '▪';
}

function matchesTree(blk: BlockNode, q: string): boolean {
    if (!q) return true;
    if (displayLabel(blk).toLowerCase().includes(q) || blk.type.toLowerCase().includes(q)) return true;
    return childBlocksOf(blk).some((c) => matchesTree(c, q));
}

const visibleBlocks = computed(() => {
    const q = activeQuery.value;
    if (!q) return props.blocks;
    return props.blocks.filter((b) => matchesTree(b, q));
});

function containsId(blk: BlockNode, targetId: string): boolean {
    return childBlocksOf(blk).some((c) => c.id === targetId || containsId(c, targetId));
}

// Auto-expand ancestors whenever a nested block is selected
watch(
    () => props.selectedId,
    (id) => {
        if (!id) return;
        for (const blk of props.blocks) {
            if (containsId(blk, id)) {
                collapsed[blk.id] = false;
            }
        }
    },
    { immediate: true },
);

function toggleCollapse(id: string): void {
    collapsed[id] = !collapsed[id];
}

function startRename(blk: BlockNode): void {
    if (props.readOnly) return;
    renamingId.value = blk.id;
    renameDraft.value = displayLabel(blk);
}

function commitRename(blk: BlockNode): void {
    if (renamingId.value !== blk.id) return;
    const next = renameDraft.value.trim();
    renamingId.value = null;
    emit('rename', blk.id, next);
}

function computeDropMode(event: DragEvent, blk: BlockNode): 'before' | 'inside' {
    if (!isContainerBlock(blk)) return 'before';
    const el = event.currentTarget as HTMLElement | null;
    if (!el) return 'inside';
    const rect = el.getBoundingClientRect();
    const offsetY = event.clientY - rect.top;
    return offsetY < rect.height * 0.3 ? 'before' : 'inside';
}
</script>

<template>
    <div style="display: flex; flex-direction: column; gap: 0.3rem;">
        <input
            v-if="depth === 0"
            v-model="localSearch"
            type="search"
            placeholder="Search layers…"
            aria-label="Search navigator layers"
            class="mb-1 w-full rounded-lg border border-gray-300 px-2 py-1 text-[11px] dark:border-gray-700 dark:bg-gray-800"
        />

        <!-- Multi-Selection Batch Action Toolbar -->
        <div
            v-if="depth === 0 && !readOnly && selectedIds.length > 1"
            class="mb-1 flex flex-wrap items-center justify-between gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-2 py-1 text-[10px] dark:border-indigo-800 dark:bg-indigo-950/40"
        >
            <span class="font-semibold text-indigo-700 dark:text-indigo-300">{{ selectedIds.length }} selected</span>
            <div class="flex items-center gap-1">
                <button type="button" @click="emit('group', selectedIds)" class="rounded bg-indigo-600 px-1.5 py-0.5 font-semibold text-white">Group</button>
                <button type="button" @click="emit('batchDuplicate', selectedIds)" class="rounded border border-indigo-300 px-1.5 py-0.5 font-medium text-indigo-700 dark:text-indigo-200">Dup</button>
                <button type="button" @click="emit('batchDelete', selectedIds)" class="rounded border border-red-300 px-1.5 py-0.5 font-medium text-red-600">Del</button>
                <button type="button" @click="emit('clearSelection')" class="px-1 text-gray-400 hover:text-gray-700" title="Clear multi-selection">&times;</button>
            </div>
        </div>

        <div v-for="blk in visibleBlocks" :key="blk.id">
            <div
                :draggable="!readOnly && renamingId !== blk.id"
                @dragstart.stop="emit('dragStart', $event, blk.id)"
                @dragover.prevent.stop="emit('dragOver', blk.id, computeDropMode($event, blk))"
                @drop.prevent.stop="emit('drop', blk.id, computeDropMode($event, blk))"
                @dragend.stop="emit('dragEnd')"
                @click="emit('select', blk.id, $event)"
                @contextmenu.prevent.stop="openContextMenu($event, blk)"
                @dblclick.stop="startRename(blk)"
                :style="{
                    display: 'flex',
                    alignItems: 'center',
                    gap: '0.3rem',
                    padding: '0.35rem 0.5rem',
                    marginLeft: depth > 0 ? `${depth * 0.7}rem` : '0',
                    ...(selectedId === blk.id
                        ? { background: '#4f46e5', color: '#fff', borderColor: '#4f46e5' }
                        : selectedIds.includes(blk.id)
                            ? { background: 'rgba(79, 70, 229, 0.14)', borderColor: '#6366f1' }
                            : {}),
                }"
                :class="[
                    'group cursor-pointer rounded-lg border border-gray-200 text-xs font-medium dark:border-gray-700',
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
                    style="width: 12px; flex-shrink: 0; font-size: 0.65rem; line-height: 1;"
                    title="Expand / Collapse"
                    aria-label="Toggle children"
                >
                    {{ collapsed[blk.id] && !activeQuery ? '▸' : '▾' }}
                </button>
                <span style="cursor: grab; flex-shrink: 0; user-select: none; opacity: 0.7;" title="Drag to reorder or nest">{{ iconFor(blk.type) }}</span>

                <input
                    v-if="renamingId === blk.id"
                    v-model="renameDraft"
                    type="text"
                    @click.stop
                    @keydown.enter="commitRename(blk)"
                    @keydown.escape="renamingId = null"
                    @blur="commitRename(blk)"
                    class="min-w-0 flex-1 rounded bg-white px-1 py-0.5 text-[11px] text-gray-900 focus:outline-none"
                />
                <span v-else class="flex-1 truncate capitalize" :title="`${displayLabel(blk)} (double-click to rename)`">
                    {{ displayLabel(blk) }}
                </span>

                <span v-if="blk.preset_id && blk.sync_mode === 'linked'" class="text-[9px] opacity-80" title="Linked Reusable Component">⧉</span>
                <span v-if="blk.locks?.move || blk.locks?.delete" class="text-[9px] opacity-80" title="Locked">🔒</span>
                <span v-if="childBlocksOf(blk).length > 0" class="text-[10px] opacity-70">({{ childBlocksOf(blk).length }})</span>

                <button
                    v-if="blk.type === 'div_block' && childBlocksOf(blk).length > 0"
                    type="button"
                    draggable="false"
                    :disabled="readOnly"
                    @dragstart.stop.prevent
                    @click.stop="emit('ungroup', blk.id)"
                    class="px-0.5 text-[10px] opacity-70 hover:opacity-100 disabled:opacity-30"
                    title="Ungroup children"
                    aria-label="Ungroup block"
                >⊟</button>
                <button
                    type="button"
                    draggable="false"
                    :disabled="readOnly"
                    @dragstart.stop.prevent
                    @click.stop="emit('toggleHidden', blk.id)"
                    class="px-0.5 text-[10px] opacity-70 hover:opacity-100 disabled:opacity-30"
                    :title="blk.data?._hidden ? 'Show block' : 'Hide block'"
                    aria-label="Toggle block visibility"
                >{{ blk.data?._hidden ? '⊘' : '👁' }}</button>
                <button
                    type="button"
                    draggable="false"
                    :disabled="readOnly"
                    @dragstart.stop.prevent
                    @click.stop="emit('duplicate', blk.id)"
                    class="px-0.5 text-[10px] opacity-70 hover:opacity-100 disabled:opacity-30"
                    title="Duplicate block"
                    aria-label="Duplicate block"
                >⧉</button>
                <button
                    type="button"
                    draggable="false"
                    :disabled="readOnly"
                    @dragstart.stop.prevent
                    @click.stop="emit('delete', blk.id)"
                    class="px-0.5 font-bold opacity-70 hover:opacity-100 disabled:opacity-30"
                    title="Delete block"
                    aria-label="Delete block"
                >&times;</button>
            </div>

            <OutlineTree
                v-if="childBlocksOf(blk).length > 0 && (!collapsed[blk.id] || Boolean(activeQuery))"
                :blocks="childBlocksOf(blk)"
                :selected-id="selectedId"
                :selected-ids="selectedIds"
                :read-only="readOnly"
                :depth="depth + 1"
                :drag-id="dragId"
                :drag-over-id="dragOverId"
                :drag-over-mode="dragOverMode"
                :search-query="activeQuery"
                style="margin-top: 0.25rem;"
                @select="(id, ev) => emit('select', id, ev)"
                @duplicate="emit('duplicate', $event)"
                @rename="(id, label) => emit('rename', id, label)"
                @delete="emit('delete', $event)"
                @toggle-hidden="emit('toggleHidden', $event)"
                @ungroup="emit('ungroup', $event)"
                @drag-start="(ev, id) => emit('dragStart', ev, id)"
                @drag-over="(id, mode) => emit('dragOver', id, mode)"
                @drop="(id, mode) => emit('drop', id, mode)"
                @drag-end="emit('dragEnd')"
            />
        </div>

        <p v-if="depth === 0 && visibleBlocks.length === 0" class="py-3 text-center text-[11px] text-gray-400">
            No matching layers.
        </p>

        <div
            v-if="depth === 0 && dragId && !readOnly"
            @dragover.prevent
            @drop.prevent="emit('dropRoot')"
            class="mt-1 rounded-lg border border-dashed border-indigo-400 bg-indigo-50/50 py-1.5 text-center text-[10px] font-semibold text-indigo-600 dark:bg-indigo-950/30 dark:text-indigo-300"
        >
            Drop here to move to root
        </div>
        <!-- Right-Click Context Menu -->
        <div
            v-if="depth === 0 && ctxMenu"
            class="fixed inset-0 z-50"
            @click="closeContextMenu"
            @contextmenu.prevent="closeContextMenu"
        >
            <div
                class="fixed w-36 rounded-lg border border-gray-200 bg-white py-1 text-[11px] shadow-xl dark:border-gray-700 dark:bg-gray-900"
                :style="{ left: `${ctxMenu.x}px`, top: `${ctxMenu.y}px` }"
                @click.stop
            >
                <button type="button" @click="emit('duplicate', ctxMenu.id); closeContextMenu()" class="block w-full px-3 py-1 text-left hover:bg-gray-100 dark:hover:bg-gray-800">Duplicate</button>
                <button type="button" @click="emit('replace', ctxMenu.id); closeContextMenu()" class="block w-full px-3 py-1 text-left hover:bg-gray-100 dark:hover:bg-gray-800">Replace Widget</button>
                <button type="button" @click="emit('toggleHidden', ctxMenu.id); closeContextMenu()" class="block w-full px-3 py-1 text-left hover:bg-gray-100 dark:hover:bg-gray-800">Hide / Show</button>
                <button v-if="selectedIds.length > 1" type="button" @click="emit('group', selectedIds); closeContextMenu()" class="block w-full px-3 py-1 text-left hover:bg-gray-100 dark:hover:bg-gray-800">Group ({{ selectedIds.length }})</button>
                <button type="button" @click="emit('delete', ctxMenu.id); closeContextMenu()" class="block w-full px-3 py-1 text-left text-red-600 hover:bg-red-50 dark:hover:bg-red-950/30">Delete</button>
            </div>
        </div>
    </div>
</template>
