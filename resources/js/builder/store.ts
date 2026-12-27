import { reactive } from 'vue';
import { canDropBlock, transformSideBySide, type DropZone } from './dropResolver';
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
        selectedIds: [] as string[],
        viewport: 'desktop' as Viewport,
        mode: 'edit' as BuilderMode,
        styleState: 'normal' as StyleState,
        leftDrawerOpen: true,
        leftTab: 'widgets' as 'widgets' | 'patterns' | 'outline' | 'inspector' | 'tokens' | 'components',
        inspectorOpen: true,
        inspectorTab: 'general' as 'general' | 'layout' | 'style' | 'interactions',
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
        const style = (blk.data.style && typeof blk.data.style === 'object' ? { ...blk.data.style } : {}) as Record<string, any>;
        const bpObj = style[bp] && typeof style[bp] === 'object' ? { ...style[bp] } : {};
        const stObj = bpObj[st] && typeof bpObj[st] === 'object' ? { ...bpObj[st] } : {};
        if (value === '') {
            delete stObj[prop];
        } else {
            stObj[prop] = value;
        }
        bpObj[st] = stObj;
        style[bp] = bpObj;
        blk.data.style = style;
        markBlockDirty(id);
        pushHistory(`style:${id}:${bp}:${st}:${prop}`);
    }

    function resetBreakpointStyles(id: string): void {
        if (state.readOnly) return;
        const bp = activeBreakpoint();
        if (bp === 'base') return;
        const blk = findBlockById(state.document.blocks, id);
        if (!blk || isLocked(blk, 'content_only')) return;
        const style = (blk.data.style && typeof blk.data.style === 'object' ? { ...blk.data.style } : {}) as Record<string, any>;
        if (!style[bp]) return;
        delete style[bp];
        blk.data.style = style;
        markBlockDirty(id);
        pushHistory();
    }

    function applyColumnProportions(containerId: string, ratios: number[]): void {
        if (state.readOnly || ratios.length === 0) return;
        const container = findBlockById(state.document.blocks, containerId);
        if (!container || !Array.isArray(container.data?.blocks)) return;
        const children = container.data.blocks as BlockNode[];
        if (children.length === 0) return;

        const bp = activeBreakpoint();
        const st = state.styleState;
        children.forEach((child, idx) => {
            const pct = ratios[idx % ratios.length];
            const style = (child.data?.style && typeof child.data.style === 'object' ? { ...child.data.style } : {}) as Record<string, any>;
            const bpObj = style[bp] && typeof style[bp] === 'object' ? { ...style[bp] } : {};
            const stObj = bpObj[st] && typeof bpObj[st] === 'object' ? { ...bpObj[st] } : {};
            stObj.flex_basis = `${pct}%`;
            bpObj[st] = stObj;
            style[bp] = bpObj;
            child.data = { ...(child.data ?? {}), style };
        });
        markFullSync();
        pushHistory();
    }

    function resizeAdjacentColumns(leftId: string, rightId: string, leftPct: number, rightPct: number): void {
        if (state.readOnly) return;
        const left = findBlockById(state.document.blocks, leftId);
        const right = findBlockById(state.document.blocks, rightId);
        if (!left || !right) return;

        const bp = activeBreakpoint();
        const st = state.styleState;
        const applyBasis = (blk: BlockNode, pct: number) => {
            const clamped = Math.round(Math.min(85, Math.max(15, pct)));
            const style = (blk.data?.style && typeof blk.data.style === 'object' ? { ...blk.data.style } : {}) as Record<string, any>;
            const bpObj = style[bp] && typeof style[bp] === 'object' ? { ...style[bp] } : {};
            const stObj = bpObj[st] && typeof bpObj[st] === 'object' ? { ...bpObj[st] } : {};
            stObj.flex_basis = `${clamped}%`;
            bpObj[st] = stObj;
            style[bp] = bpObj;
            blk.data = { ...(blk.data ?? {}), style };
        };

        applyBasis(left, leftPct);
        applyBasis(right, rightPct);
        markFullSync();
        pushHistory();
    }

    function updateStylesBatch(id: string, entries: Record<string, string>): void {
        if (state.readOnly) return;
        const blk = findBlockById(state.document.blocks, id);
        if (!blk || isLocked(blk, 'content_only')) return;
        const keys = Object.keys(entries);
        if (keys.length === 0) return;
        const bp = activeBreakpoint();
        const st = state.styleState;
        const style = (blk.data.style && typeof blk.data.style === 'object' ? blk.data.style : {}) as Record<string, any>;
        style[bp] = style[bp] && typeof style[bp] === 'object' ? style[bp] : {};
        style[bp][st] = style[bp][st] && typeof style[bp][st] === 'object' ? style[bp][st] : {};
        for (const [prop, value] of Object.entries(entries)) {
            style[bp][st][prop] = value;
        }
        blk.data.style = style;
        markBlockDirty(id);
        pushHistory();
    }

    function moveBlockRelative(draggedId: string, targetId: string, position: 'before' | 'after' | 'inside'): boolean {
        if (state.readOnly || draggedId === targetId) return false;
        const check = canDropBlock(state.document.blocks, draggedId, targetId, position);
        if (!check.allowed) return false;
        if (position === 'inside') {
            moveBlock(draggedId, 9999, targetId, 0);
            return true;
        }
        const targetLoc = findBlockLocation(state.document.blocks, targetId);
        if (!targetLoc) return false;
        const parentId = targetLoc.parent ? targetLoc.parent.id : null;
        const insertIndex = position === 'after' ? targetLoc.index + 1 : targetLoc.index;
        moveBlock(draggedId, insertIndex, parentId, 0);
        return true;
    }

    function dropBlockWithTransform(draggedId: string, targetId: string, zone: DropZone): boolean {
        if (state.readOnly) return false;
        if (zone === 'left' || zone === 'right') {
            const next = transformSideBySide(state.document.blocks, draggedId, targetId, zone, makeUuid);
            if (!next) return false;
            state.document.blocks = next;
            state.selectedId = draggedId;
            markFullSync();
            pushHistory();
            return true;
        }
        return moveBlockRelative(draggedId, targetId, zone);
    }

    function replaceBlock(id: string, newType: string): boolean {
        if (state.readOnly) return false;
        const blk = findBlockById(state.document.blocks, id);
        if (!blk || isLocked(blk, 'content_only')) return false;
        const def = state.bootstrap?.widgets.find((w) => w.type === newType);
        if (!def) return false;

        const prevData = blk.data && typeof blk.data === 'object' ? blk.data : {};
        const nextData: Record<string, unknown> = JSON.parse(JSON.stringify(def.default_data ?? {}));

        // Preserve transferable styling, metadata, and shared content fields
        if (prevData.style !== undefined) nextData.style = JSON.parse(JSON.stringify(prevData.style));
        if (prevData.classes !== undefined) nextData.classes = JSON.parse(JSON.stringify(prevData.classes));
        if (prevData._label !== undefined) nextData._label = prevData._label;
        for (const sharedKey of ['heading', 'text', 'content', 'label', 'url', 'title', 'subtitle', 'align']) {
            if (sharedKey in prevData && sharedKey in nextData) {
                nextData[sharedKey] = prevData[sharedKey];
            }
        }

        blk.type = newType;
        blk.data = nextData;
        markFullSync();
        pushHistory();
        return true;
    }

    function adjustZIndex(id: string, action: 'forward' | 'backward' | 'front' | 'back'): void {
        if (state.readOnly) return;
        const blk = findBlockById(state.document.blocks, id);
        if (!blk || isLocked(blk, 'content_only')) return;
        const bp = activeBreakpoint();
        const st = state.styleState;
        const style = (blk.data.style && typeof blk.data.style === 'object' ? blk.data.style : {}) as Record<string, any>;
        const currentRaw = style?.[bp]?.[st]?.z_index ?? style?.base?.normal?.z_index ?? '0';
        const current = Number.parseInt(String(currentRaw), 10) || 0;
        let next = current;
        if (action === 'forward') next = current + 1;
        else if (action === 'backward') next = Math.max(0, current - 1);
        else if (action === 'front') next = 50;
        else if (action === 'back') next = 0;
        updateStylesBatch(id, { z_index: String(next) });
    }

    function convertLayout(id: string, mode: 'block' | 'flex-row' | 'flex-col' | 'grid-2' | 'grid-3'): void {
        if (state.readOnly) return;
        const blk = findBlockById(state.document.blocks, id);
        if (!blk || isLocked(blk, 'content_only')) return;
        if (mode === 'block') {
            updateStylesBatch(id, { display: 'block' });
        } else if (mode === 'flex-row') {
            updateStylesBatch(id, { display: 'flex', flex_direction: 'row', gap: '16px', align_items: 'center' });
        } else if (mode === 'flex-col') {
            updateStylesBatch(id, { display: 'flex', flex_direction: 'column', gap: '16px', align_items: 'stretch' });
        } else if (mode === 'grid-2') {
            updateStylesBatch(id, { display: 'grid', grid_columns: 'repeat(2, minmax(0, 1fr))', gap: '16px' });
        } else if (mode === 'grid-3') {
            updateStylesBatch(id, { display: 'grid', grid_columns: 'repeat(3, minmax(0, 1fr))', gap: '16px' });
        }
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

    function toggleSelectBlock(id: string, additive = false): void {
        if (!additive) {
            state.selectedId = id;
            state.selectedIds = [id];
            return;
        }
        const exists = state.selectedIds.includes(id);
        if (exists) {
            const next = state.selectedIds.filter((x) => x !== id);
            state.selectedIds = next;
            state.selectedId = next[next.length - 1] ?? null;
        } else {
            state.selectedIds = [...state.selectedIds, id];
            state.selectedId = id;
        }
    }

    function clearMultiSelection(): void {
        state.selectedIds = state.selectedId ? [state.selectedId] : [];
    }

    function groupBlocks(ids: string[]): BlockNode | null {
        if (state.readOnly || ids.length < 2) return null;
        const uniqueIds = Array.from(new Set(ids));
        const extracted: BlockNode[] = [];
        let firstIndex = -1;

        for (let i = 0; i < state.document.blocks.length; i++) {
            const blk = state.document.blocks[i];
            if (uniqueIds.includes(blk.id) && !isLocked(blk, 'move')) {
                if (firstIndex === -1) firstIndex = i;
                extracted.push(blk);
            }
        }

        if (extracted.length < 2 || firstIndex === -1) return null;

        const extractedSet = new Set(extracted.map((b) => b.id));
        state.document.blocks = state.document.blocks.filter((b) => !extractedSet.has(b.id));

        const groupNode: BlockNode = {
            id: makeUuid(),
            type: 'div_block',
            schema_version: 1,
            data: {
                _label: 'Group',
                blocks: extracted,
            },
        };

        state.document.blocks.splice(Math.min(firstIndex, state.document.blocks.length), 0, groupNode);
        state.selectedId = groupNode.id;
        state.selectedIds = [groupNode.id];
        state.forceFullSync = true;
        pushHistory();

        return groupNode;
    }

    function ungroupBlock(id: string): boolean {
        if (state.readOnly) return false;
        const idx = state.document.blocks.findIndex((b) => b.id === id);
        if (idx === -1) return false;
        const target = state.document.blocks[idx];
        const children = Array.isArray(target.data?.blocks) ? (target.data.blocks as BlockNode[]) : [];
        if (children.length === 0) return false;

        state.document.blocks.splice(idx, 1, ...children);
        state.selectedId = children[0]?.id ?? null;
        state.selectedIds = children.map((c) => c.id);
        state.forceFullSync = true;
        pushHistory();

        return true;
    }

    function deleteBlocks(ids: string[]): number {
        if (state.readOnly || ids.length === 0) return 0;
        let removed = 0;
        for (const id of Array.from(new Set(ids))) {
            const blk = findBlockById(state.document.blocks, id);
            if (!blk || isLocked(blk, 'delete')) continue;
            if (removeBlockById(state.document.blocks, id)) {
                removed++;
            }
        }
        if (removed > 0) {
            state.selectedId = state.document.blocks[0]?.id ?? null;
            state.selectedIds = state.selectedId ? [state.selectedId] : [];
            state.forceFullSync = true;
            pushHistory();
        }
        return removed;
    }

    function duplicateBlocks(ids: string[]): number {
        if (state.readOnly || ids.length === 0) return 0;
        let duplicated = 0;
        for (const id of Array.from(new Set(ids))) {
            const blk = findBlockById(state.document.blocks, id);
            if (!blk) continue;
            const copy = reassignIds(JSON.parse(JSON.stringify(blk)) as BlockNode, makeUuid);
            const idx = state.document.blocks.findIndex((b) => b.id === id);
            if (idx !== -1) {
                state.document.blocks.splice(idx + 1, 0, copy);
                duplicated++;
            }
        }
        if (duplicated > 0) {
            state.forceFullSync = true;
            pushHistory();
        }
        return duplicated;
    }

    function selectRange(targetId: string, orderedIds: string[]): void {
        if (!state.selectedId || !orderedIds.includes(state.selectedId) || !orderedIds.includes(targetId)) {
            toggleSelectBlock(targetId, false);
            return;
        }
        const a = orderedIds.indexOf(state.selectedId);
        const b = orderedIds.indexOf(targetId);
        const [start, end] = a <= b ? [a, b] : [b, a];
        state.selectedIds = orderedIds.slice(start, end + 1);
        state.selectedId = targetId;
    }

    function detachInstance(id: string): boolean {
        if (state.readOnly) return false;
        const blk = findBlockById(state.document.blocks, id);
        if (!blk || !blk.preset_id) return false;
        blk.sync_mode = 'detached';
        markBlockDirty(id);
        pushHistory();
        return true;
    }

    function toggleHidden(id: string): void {
        if (state.readOnly) return;
        const blk = findBlockById(state.document.blocks, id);
        if (!blk) return;
        blk.data._hidden = !Boolean(blk.data._hidden);
        markBlockDirty(id);
        pushHistory();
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
        toggleSelectBlock,
        selectRange,
        clearMultiSelection,
        groupBlocks,
        ungroupBlock,
        deleteBlocks,
        duplicateBlocks,
        detachInstance,
        toggleHidden,
        duplicateBlock,
        moveBlock,
        moveBlockRelative,
        dropBlockWithTransform,
        replaceBlock,
        updateField,
        updateStyle,
        updateStylesBatch,
        applyColumnProportions,
        resizeAdjacentColumns,
        resetBreakpointStyles,
        adjustZIndex,
        convertLayout,
        copyBlock,
        pasteBlock,
        copyStyle,
        pasteStyle,
        undo,
        redo,
        pushHistory,
    };
}
