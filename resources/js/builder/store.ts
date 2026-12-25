import { reactive } from 'vue';
import {
    duplicateBlockById,
    findBlockById,
    findBlockLocation,
    findRootBlockId,
    insertBlockAt,
    moveBlockById,
    reassignIds,
    removeBlockById,
} from './tree';
import type {
    BlockDocument,
    BlockNode,
    Breakpoint,
    BuilderBootstrap,
    BuilderMode,
    HealthIssue,
    StyleState,
    Viewport,
} from './types';

function cloneBlocks(blocks: BlockNode[]): BlockNode[] {
    return JSON.parse(JSON.stringify(blocks));
}

function makeUuid(): string {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }
    return 'blk-' + Math.random().toString(36).slice(2, 11);
}

export function createBuilderStore() {
    const state = reactive({
        loaded: false,
        saving: false,
        loadingLatest: false,
        dirty: false,
        conflict: false,
        conflictRevision: null as number | null,
        statusMessage: '',
        bootstrap: null as BuilderBootstrap | null,
        documentRevision: 0,
        readOnly: false,
        lockToken: null as string | null,
        lockOwnerName: '',
        document: { schema_version: 1, blocks: [] } as BlockDocument,
        selectedId: null as string | null,
        viewport: 'desktop' as Viewport,
        mode: 'edit' as BuilderMode,
        styleState: 'normal' as StyleState,
        leftDrawerOpen: true,
        leftTab: 'widgets' as 'widgets' | 'patterns' | 'outline' | 'inspector',
        inspectorOpen: true,
        inspectorTab: 'general' as 'general' | 'style' | 'interactions',
        healthDrawerOpen: false,
        healthIssues: [] as HealthIssue[],
        history: [] as BlockNode[][],
        historyIndex: -1,
        clipboardBlock: null as BlockNode | null,
        clipboardStyle: null as Record<string, unknown> | null,
        pendingPatchBlockId: null as string | null,
        forceFullSync: true,
    });

    function markBlockDirty(id: string): void {
        const rootId = findRootBlockId(state.document.blocks, id);
        if (!rootId) {
            state.forceFullSync = true;
            state.pendingPatchBlockId = null;
            return;
        }
        if (state.forceFullSync) return;
        if (state.pendingPatchBlockId === null || state.pendingPatchBlockId === rootId) {
            state.pendingPatchBlockId = rootId;
        } else {
            state.forceFullSync = true;
            state.pendingPatchBlockId = null;
        }
    }

    function markFullSync(): void {
        state.forceFullSync = true;
        state.pendingPatchBlockId = null;
    }

    function activeBreakpoint(): Breakpoint {
        return state.viewport === 'mobile' ? 'mobile' : state.viewport === 'tablet' ? 'tablet' : 'base';
    }

    function canBypassLocks(): boolean {
        return Boolean(state.bootstrap?.permissions.canLock);
    }

    function isLocked(block: BlockNode, key: 'move' | 'delete' | 'content_only'): boolean {
        if (canBypassLocks()) return false;
        return Boolean(block.locks?.[key]);
    }

    let lastCoalesceKey = '';
    let lastCoalesceAt = 0;

    function pushHistory(coalesceKey?: string): void {
        const snapshot = cloneBlocks(state.document.blocks);
        if (state.historyIndex >= 0 && JSON.stringify(state.history[state.historyIndex]) === JSON.stringify(snapshot)) {
            return;
        }
        const now = Date.now();
        if (coalesceKey && coalesceKey === lastCoalesceKey && now - lastCoalesceAt < 650 && state.historyIndex > 0) {
            state.history[state.historyIndex] = snapshot;
            lastCoalesceAt = now;
            state.dirty = true;
            return;
        }
        lastCoalesceKey = coalesceKey ?? '';
        lastCoalesceAt = now;
        state.history = state.history.slice(0, Math.max(0, state.historyIndex + 1));
        state.history.push(snapshot);
        if (state.history.length > 50) {
            state.history.shift();
        }
        state.historyIndex = state.history.length - 1;
        state.dirty = true;
    }

    function init(data: BuilderBootstrap): void {
        state.bootstrap = data;
        state.document = {
            schema_version: data.document.schema_version || 1,
            blocks: cloneBlocks(data.document.blocks || []),
        };
        state.history = [cloneBlocks(state.document.blocks)];
        state.historyIndex = 0;
        state.documentRevision = Number.isInteger(data.document_revision) ? data.document_revision : 0;
        state.readOnly = data.lock ? !data.lock.acquired : false;
        state.lockToken = data.lock?.token ?? null;
        state.lockOwnerName = data.lock?.owner_name || 'another editor';
        if (state.readOnly) {
            state.mode = 'preview';
        }
        state.selectedId = null;
        state.healthIssues = [];
        state.healthDrawerOpen = false;
        state.conflict = false;
        state.conflictRevision = null;
        state.dirty = false;
        state.loaded = true;
    }

    function selectedBlock(): BlockNode | null {
        if (!state.selectedId) return null;
        return findBlockById(state.document.blocks, state.selectedId);
    }

    function addBlock(type: string, position?: number, parentId?: string | null, slotIndex = 0): void {
        if (state.readOnly) return;
        const def = state.bootstrap?.widgets.find((w) => w.type === type);
        if (!def) return;
        const node: BlockNode = {
            id: makeUuid(),
            type: def.type,
            schema_version: def.schema_version || 1,
            data: JSON.parse(JSON.stringify(def.default_data || {})),
        };
        if (!insertBlockAt(state.document.blocks, node, position, parentId, slotIndex)) {
            return;
        }
        state.selectedId = node.id;
        state.inspectorOpen = true;
        markFullSync();
        pushHistory();
    }

    function insertBlocks(blocks: Array<{ type: string; schema_version?: number; data?: Record<string, unknown> }>): void {
        if (state.readOnly || blocks.length === 0) return;

        const nodes: BlockNode[] = blocks.map((block) => ({
            id: makeUuid(),
            type: block.type,
            schema_version: block.schema_version || 1,
            data: JSON.parse(JSON.stringify(block.data || {})),
        }));

        const selectedIndex = state.selectedId
            ? state.document.blocks.findIndex((block) => block.id === state.selectedId)
            : -1;
        const position = selectedIndex >= 0 ? selectedIndex + 1 : state.document.blocks.length;

        state.document.blocks.splice(position, 0, ...nodes);
        state.selectedId = nodes[0].id;
        state.inspectorOpen = true;
        pushHistory();
    }

    function deleteBlock(id: string): void {
        if (state.readOnly) return;
        const loc = findBlockLocation(state.document.blocks, id);
        if (!loc || isLocked(loc.list[loc.index], 'delete')) return;
        const fallbackId = loc.list[loc.index - 1]?.id ?? loc.list[loc.index + 1]?.id ?? loc.parent?.id ?? null;
        removeBlockById(state.document.blocks, id);
        if (state.selectedId === id) {
            state.selectedId = fallbackId;
        }
        markFullSync();
        pushHistory();
    }

    function duplicateBlock(id: string): void {
        if (state.readOnly) return;
        const copy = duplicateBlockById(state.document.blocks, id, makeUuid);
        if (!copy) return;
        state.selectedId = copy.id;
        markFullSync();
        pushHistory();
    }

    function moveBlock(id: string, toIndex: number, targetParentId?: string | null, targetSlotIndex = 0): void {
        if (state.readOnly) return;
        const blk = findBlockById(state.document.blocks, id);
        if (!blk || isLocked(blk, 'move')) return;
        if (!moveBlockById(state.document.blocks, id, toIndex, targetParentId, targetSlotIndex)) {
            return;
        }
        markFullSync();
        pushHistory();
    }

    function updateField(id: string, field: string, value: unknown): void {
        if (state.readOnly) return;
        const blk = findBlockById(state.document.blocks, id);
        if (!blk || (blk.preset_id && blk.sync_mode === 'linked')) return;
        blk.data[field] = value;
        markBlockDirty(id);
        pushHistory(`field:${id}:${field}`);
    }

    function updateStyle(id: string, prop: string, value: string): void {
        if (state.readOnly) return;
        const blk = findBlockById(state.document.blocks, id);
        if (!blk || isLocked(blk, 'content_only')) return;
        const bp = activeBreakpoint();
        const st = state.styleState;
        const style = (blk.data.style && typeof blk.data.style === 'object' ? blk.data.style : {}) as Record<string, any>;
        style[bp] = style[bp] && typeof style[bp] === 'object' ? style[bp] : {};
        style[bp][st] = style[bp][st] && typeof style[bp][st] === 'object' ? style[bp][st] : {};
        style[bp][st][prop] = value;
        blk.data.style = style;
        markBlockDirty(id);
        pushHistory(`style:${id}:${bp}:${st}:${prop}`);
    }

    function copyBlock(id: string): boolean {
        const blk = findBlockById(state.document.blocks, id);
        if (!blk) return false;
        state.clipboardBlock = JSON.parse(JSON.stringify(blk)) as BlockNode;
        return true;
    }

    function pasteBlock(afterId?: string | null): boolean {
        if (state.readOnly || !state.clipboardBlock) return false;
        const copy = reassignIds(JSON.parse(JSON.stringify(state.clipboardBlock)) as BlockNode, makeUuid);
        if (afterId) {
            const loc = findBlockLocation(state.document.blocks, afterId);
            if (loc) {
                loc.list.splice(loc.index + 1, 0, copy);
                state.selectedId = copy.id;
                pushHistory();
                return true;
            }
        }
        state.document.blocks.push(copy);
        state.selectedId = copy.id;
        pushHistory();
        return true;
    }

    function copyStyle(id: string): boolean {
        const blk = findBlockById(state.document.blocks, id);
        if (!blk || !blk.data?.style || typeof blk.data.style !== 'object') return false;
        state.clipboardStyle = JSON.parse(JSON.stringify(blk.data.style)) as Record<string, unknown>;
        return true;
    }

    function pasteStyle(id: string): boolean {
        if (state.readOnly || !state.clipboardStyle) return false;
        const blk = findBlockById(state.document.blocks, id);
        if (!blk || isLocked(blk, 'content_only')) return false;
        blk.data.style = JSON.parse(JSON.stringify(state.clipboardStyle));
        pushHistory();
        return true;
    }

    function undo(): void {
        if (state.readOnly || state.historyIndex <= 0) return;
        state.historyIndex--;
        state.document.blocks = cloneBlocks(state.history[state.historyIndex]);
        markFullSync();
    }

    function redo(): void {
        if (state.readOnly || state.historyIndex >= state.history.length - 1) return;
        state.historyIndex++;
        state.document.blocks = cloneBlocks(state.history[state.historyIndex]);
        markFullSync();
    }

    return {
        state,
        activeBreakpoint,
        canBypassLocks,
        isLocked,
        init,
        selectedBlock,
        addBlock,
        insertBlocks,
        deleteBlock,
        duplicateBlock,
        moveBlock,
        updateField,
        updateStyle,
        copyBlock,
        pasteBlock,
        copyStyle,
        pasteStyle,
        undo,
        redo,
        pushHistory,
    };
}
