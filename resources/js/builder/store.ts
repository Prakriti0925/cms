import { reactive } from 'vue';
import { copyBreakpointStylesMap } from './responsiveStyle';
import { applyPresetToBlockStyle, type DesignPreset } from './stylePresetEngine';
import { canDropBlock, placeBlockInGridCell, transformSideBySide, type DropZone } from './dropResolver';
import { reorderLayer, type LayerAction } from './layerEngine';
import { isBlockLocked, setBlocksLockState } from './layerLockEngine';
import { updateGroupInTree } from './groupingEngine';
import { duplicateBlocksInTree, type DuplicateOptions } from './duplicationEngine';
import {
    createBlocksClipboard,
    createStyleClipboard,
    mergePastedStyles,
    prepareBlocksForPaste,
    type ClipboardPayload,
    type PasteBlockMode,
    type PasteStyleMode,
} from './clipboardEngine';
import { extractRotationFromTransform, mergeRotationIntoTransform } from './rotationEngine';
import { computeGroupRotationUpdates, type GroupBlockRect } from './groupRotationEngine';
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
        inspectorTab: 'general' as 'general' | 'layout' | 'style' | 'interactions' | 'advanced',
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
        if (block.data?._locked) return true;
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

        const nodes: BlockNode[] = blocks.map((block) =>
            reassignIds(
                {
                    id: makeUuid(),
                    type: block.type,
                    schema_version: block.schema_version || 1,
                    data: JSON.parse(JSON.stringify(block.data || {})),
                },
                makeUuid,
            ),
        );

        const selectedIndex = state.selectedId
            ? state.document.blocks.findIndex((block) => block.id === state.selectedId)
            : -1;
        const position = selectedIndex >= 0 ? selectedIndex + 1 : state.document.blocks.length;

        state.document.blocks.splice(position, 0, ...nodes);
        state.selectedId = nodes[0].id;
        state.selectedIds = [nodes[0].id];
        state.inspectorOpen = true;
        markFullSync();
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

    function copyBreakpointStyles(id: string, fromBp: Breakpoint): void {
        if (state.readOnly) return;
        const toBp = activeBreakpoint();
        if (fromBp === toBp) return;
        const blk = findBlockById(state.document.blocks, id);
        if (!blk || isLocked(blk, 'content_only')) return;
        const st = state.styleState;
        const style = (blk.data.style && typeof blk.data.style === 'object' ? { ...blk.data.style } : {}) as Record<string, any>;
        const copied = copyBreakpointStylesMap(style, fromBp, toBp, st);
        if (Object.keys(copied).length === 0) return;
        const bpObj = style[toBp] && typeof style[toBp] === 'object' ? { ...style[toBp] } : {};
        const stObj = bpObj[st] && typeof bpObj[st] === 'object' ? { ...bpObj[st] } : {};
        bpObj[st] = { ...stObj, ...copied };
        style[toBp] = bpObj;
        blk.data.style = style;
        markBlockDirty(id);
        pushHistory();
    }

    function applyStylePreset(id: string, preset: DesignPreset, preserveLocal = false): void {
        if (state.readOnly) return;
        const blk = findBlockById(state.document.blocks, id);
        if (!blk || isLocked(blk, 'content_only')) return;
        blk.data.style = applyPresetToBlockStyle(blk.data.style as Record<string, any>, preset, preserveLocal);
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
        const draggedLoc = findBlockLocation(state.document.blocks, draggedId);
        const targetLoc = findBlockLocation(state.document.blocks, targetId);
        if (!draggedLoc || !targetLoc) return false;
        const parentId = targetLoc.parent ? targetLoc.parent.id : null;
        let insertIndex = position === 'after' ? targetLoc.index + 1 : targetLoc.index;
        if (draggedLoc.list === targetLoc.list && draggedLoc.index < insertIndex) {
            insertIndex -= 1;
        }
        if (draggedLoc.list === targetLoc.list && draggedLoc.index === insertIndex) {
            return false;
        }
        moveBlock(draggedId, insertIndex, parentId, targetLoc.slotIndex);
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

    function setMultiSelection(ids: string[]): void {
        const unique = Array.from(new Set(ids.filter((id) => Boolean(findBlockById(state.document.blocks, id)))));
        state.selectedIds = unique;
        state.selectedId = unique.length > 0 ? unique[unique.length - 1] : null;
    }

    function dropBlockInGridCell(draggedId: string, gridId: string, col: number, row: number): boolean {
        if (state.readOnly) return false;
        const nextBlocks = placeBlockInGridCell(state.document.blocks, draggedId, gridId, col, row, activeBreakpoint());
        if (!nextBlocks) return false;
        state.document.blocks = nextBlocks;
        state.selectedId = draggedId;
        state.selectedIds = [draggedId];
        markFullSync();
        pushHistory();
        return true;
    }

    function alignBlocks(ids: string[], mode: 'left' | 'center' | 'right' | 'top' | 'middle' | 'bottom'): void {
        if (state.readOnly || ids.length < 2) return;
        const bp = activeBreakpoint();
        const st = state.styleState;
        const alignMap: Record<string, Record<string, string>> = {
            left: { align_self: 'flex-start', margin_left: '0px', margin_right: 'auto' },
            center: { align_self: 'center', margin_left: 'auto', margin_right: 'auto' },
            right: { align_self: 'flex-end', margin_left: 'auto', margin_right: '0px' },
            top: { align_self: 'flex-start' },
            middle: { align_self: 'center' },
            bottom: { align_self: 'flex-end' },
        };
        const patch = alignMap[mode];
        if (!patch) return;
        let changed = false;
        for (const id of ids) {
            const blk = findBlockById(state.document.blocks, id);
            if (!blk || isLocked(blk, 'move')) continue;
            const style = (blk.data?.style && typeof blk.data.style === 'object' ? { ...blk.data.style } : {}) as Record<string, any>;
            const bpObj = style[bp] && typeof style[bp] === 'object' ? { ...style[bp] } : {};
            const stObj = bpObj[st] && typeof bpObj[st] === 'object' ? { ...bpObj[st] } : {};
            Object.assign(stObj, patch);
            bpObj[st] = stObj;
            style[bp] = bpObj;
            blk.data = { ...(blk.data ?? {}), style };
            changed = true;
        }
        if (changed) {
            markFullSync();
            pushHistory();
        }
    }

    function distributeBlocks(ids: string[], axis: 'horizontal' | 'vertical', gapPx = 16): void {
        if (state.readOnly || ids.length < 3) return;
        const bp = activeBreakpoint();
        const st = state.styleState;
        let changed = false;
        ids.forEach((id, idx) => {
            if (idx === 0) return;
            const blk = findBlockById(state.document.blocks, id);
            if (!blk || isLocked(blk, 'move')) return;
            const style = (blk.data?.style && typeof blk.data.style === 'object' ? { ...blk.data.style } : {}) as Record<string, any>;
            const bpObj = style[bp] && typeof style[bp] === 'object' ? { ...style[bp] } : {};
            const stObj = bpObj[st] && typeof bpObj[st] === 'object' ? { ...bpObj[st] } : {};
            if (axis === 'horizontal') stObj.margin_left = `${Math.max(0, Math.round(gapPx))}px`;
            else stObj.margin_top = `${Math.max(0, Math.round(gapPx))}px`;
            bpObj[st] = stObj;
            style[bp] = bpObj;
            blk.data = { ...(blk.data ?? {}), style };
            changed = true;
        });
        if (changed) {
            markFullSync();
            pushHistory();
        }
    }

    function moveBlocksDelta(ids: string[], deltaX: number, deltaY: number): void {
        if (state.readOnly || ids.length === 0 || (deltaX === 0 && deltaY === 0)) return;
        const bp = activeBreakpoint();
        const st = state.styleState;
        let changed = false;
        for (const id of ids) {
            const blk = findBlockById(state.document.blocks, id);
            if (!blk || isLocked(blk, 'move')) continue;
            const style = (blk.data?.style && typeof blk.data.style === 'object' ? { ...blk.data.style } : {}) as Record<string, any>;
            const bpObj = style[bp] && typeof style[bp] === 'object' ? { ...style[bp] } : {};
            const stObj = bpObj[st] && typeof bpObj[st] === 'object' ? { ...bpObj[st] } : {};
            if (!stObj.position || stObj.position === 'static') stObj.position = 'relative';
            const curLeft = Number.parseFloat(String(stObj.left ?? '0')) || 0;
            const curTop = Number.parseFloat(String(stObj.top ?? '0')) || 0;
            stObj.left = `${Math.round(curLeft + deltaX)}px`;
            stObj.top = `${Math.round(curTop + deltaY)}px`;
            bpObj[st] = stObj;
            style[bp] = bpObj;
            blk.data = { ...(blk.data ?? {}), style };
            changed = true;
        }
        if (changed) {
            markFullSync();
            pushHistory();
        }
    }

    function rotateBlocks(ids: string[], angle: number): void {
        if (state.readOnly || ids.length === 0 || !Number.isFinite(angle)) return;
        const bp = activeBreakpoint();
        const st = state.styleState;
        let changed = false;
        for (const id of ids) {
            const blk = findBlockById(state.document.blocks, id);
            if (!blk || isLocked(blk, 'move')) continue;
            const style = (blk.data?.style && typeof blk.data.style === 'object' ? { ...blk.data.style } : {}) as Record<string, any>;
            const bpObj = style[bp] && typeof style[bp] === 'object' ? { ...style[bp] } : {};
            const stObj = bpObj[st] && typeof bpObj[st] === 'object' ? { ...bpObj[st] } : {};
            const curRot = extractRotationFromTransform(typeof stObj.transform === 'string' ? stObj.transform : undefined);
            const nextTr = mergeRotationIntoTransform(typeof stObj.transform === 'string' ? stObj.transform : undefined, curRot + angle);
            if (nextTr) stObj.transform = nextTr;
            else delete stObj.transform;
            bpObj[st] = stObj;
            style[bp] = bpObj;
            blk.data = { ...(blk.data ?? {}), style };
            changed = true;
        }
        if (changed) {
            markFullSync();
            pushHistory();
        }
    }

    function rotateBlocksAroundCenter(
        ids: string[],
        angle: number,
        center: { x: number; y: number },
        rects?: readonly GroupBlockRect[],
    ): void {
        if (state.readOnly || ids.length === 0 || !Number.isFinite(angle) || angle === 0) return;
        const bp = activeBreakpoint();
        const st = state.styleState;
        const rectMap = new Map((rects ?? []).map((r) => [r.id, r]));
        const items: GroupBlockRect[] = [];
        for (const id of ids) {
            const blk = findBlockById(state.document.blocks, id);
            if (!blk || isLocked(blk, 'move')) continue;
            const stObj = ((blk.data?.style as Record<string, any> | undefined)?.[bp]?.[st] ?? {}) as Record<string, any>;
            const curRot = extractRotationFromTransform(typeof stObj.transform === 'string' ? stObj.transform : undefined);
            const r = rectMap.get(id);
            items.push({
                id,
                left: r ? r.left : (Number.parseFloat(String(stObj.left ?? '0')) || 0),
                top: r ? r.top : (Number.parseFloat(String(stObj.top ?? '0')) || 0),
                width: r ? r.width : (Number.parseFloat(String(stObj.width ?? '100')) || 100),
                height: r ? r.height : (Number.parseFloat(String(stObj.height ?? '40')) || 40),
                rotation: curRot,
            });
        }
        if (items.length === 0) return;
        const updates = computeGroupRotationUpdates(items, angle, center);
        let changed = false;
        for (const u of updates) {
            const blk = findBlockById(state.document.blocks, u.id);
            if (!blk) continue;
            const style = (blk.data?.style && typeof blk.data.style === 'object' ? { ...blk.data.style } : {}) as Record<string, any>;
            const bpObj = style[bp] && typeof style[bp] === 'object' ? { ...style[bp] } : {};
            const stObj = bpObj[st] && typeof bpObj[st] === 'object' ? { ...bpObj[st] } : {};
            if (!stObj.position || stObj.position === 'static') stObj.position = 'relative';
            const curLeft = Number.parseFloat(String(stObj.left ?? '0')) || 0;
            const curTop = Number.parseFloat(String(stObj.top ?? '0')) || 0;
            stObj.left = `${Math.round(curLeft + u.dx)}px`;
            stObj.top = `${Math.round(curTop + u.dy)}px`;
            const nextTr = mergeRotationIntoTransform(typeof stObj.transform === 'string' ? stObj.transform : undefined, u.nextRotation);
            if (nextTr) stObj.transform = nextTr;
            else delete stObj.transform;
            bpObj[st] = stObj;
            style[bp] = bpObj;
            blk.data = { ...(blk.data ?? {}), style };
            changed = true;
        }
        if (changed) {
            markFullSync();
            pushHistory();
        }
    }

    function applyLayerOrder(id: string, action: LayerAction): boolean {
        if (state.readOnly) return false;
        const res = reorderLayer(state.document.blocks, id, action);
        if (!res.changed) return false;
        state.document.blocks = res.blocks;
        markFullSync();
        pushHistory();
        return true;
    }

    const bringToFront = (id: string) => applyLayerOrder(id, 'front');
    const bringForward = (id: string) => applyLayerOrder(id, 'forward');
    const sendBackward = (id: string) => applyLayerOrder(id, 'backward');
    const sendToBack = (id: string) => applyLayerOrder(id, 'back');

    function lockBlocks(ids: string[], recursive = false): boolean {
        if (state.readOnly || ids.length === 0) return false;
        if (!setBlocksLockState(state.document.blocks, ids, true, recursive)) return false;
        markFullSync();
        pushHistory();
        return true;
    }

    function unlockBlocks(ids: string[], recursive = false): boolean {
        if (state.readOnly || ids.length === 0) return false;
        if (!setBlocksLockState(state.document.blocks, ids, false, recursive)) return false;
        markFullSync();
        pushHistory();
        return true;
    }

    const lockBlock = (id: string, recursive = false) => lockBlocks([id], recursive);
    const unlockBlock = (id: string, recursive = false) => unlockBlocks([id], recursive);

    function toggleLockBlocks(ids: string[], recursive = false): boolean {
        if (state.readOnly || ids.length === 0) return false;
        const allLocked = ids.every((id) => isBlockLocked(findBlockById(state.document.blocks, id)));
        return allLocked ? unlockBlocks(ids, recursive) : lockBlocks(ids, recursive);
    }

    function updateGroup(groupId: string, changes: Record<string, any>): boolean {
        if (state.readOnly || !groupId) return false;
        const res = updateGroupInTree(state.document.blocks, groupId, changes);
        if (!res.changed) return false;
        state.document.blocks = res.blocks;
        markFullSync();
        pushHistory();
        return true;
    }

    function duplicateBlocksWithOffset(ids: string[], offset?: { x: number; y: number }): string[] {
        if (state.readOnly || ids.length === 0) return [];
        const opts: DuplicateOptions = {
            offsetX: offset?.x ?? 0,
            offsetY: offset?.y ?? 0,
            gridSize: 8,
            breakpoint: activeBreakpoint(),
            styleState: state.styleState,
        };
        const res = duplicateBlocksInTree(state.document.blocks, ids, makeUuid, opts);
        if (!res.changed) return [];
        state.document.blocks = res.blocks;
        state.selectedIds = res.newIds;
        state.selectedId = res.newIds[res.newIds.length - 1] ?? null;
        markFullSync();
        pushHistory();
        return res.newIds;
    }

    const duplicateGroup = (groupId: string, offset?: { x: number; y: number }) =>
        duplicateBlocksWithOffset([groupId], offset);

    let internalBlocksClipboard: ClipboardPayload | null = null;
    let internalStylesClipboard: ClipboardPayload | null = null;

    function copyBlocks(ids: string[]): boolean {
        const blocks = ids
            .map((id) => findBlockById(state.document.blocks, id))
            .filter((b): b is BlockNode => Boolean(b));
        if (blocks.length === 0) return false;
        internalBlocksClipboard = createBlocksClipboard(blocks);
        if (blocks[0].data?.style && typeof blocks[0].data.style === 'object') {
            internalStylesClipboard = createStyleClipboard(blocks[0].data.style as Record<string, any>, activeBreakpoint());
        }
        return true;
    }

    function pasteBlocks(mode: PasteBlockMode = 'full', targetContainerId?: string | null): string[] {
        if (state.readOnly || !internalBlocksClipboard) return [];
        const prepared = prepareBlocksForPaste(internalBlocksClipboard, makeUuid, mode);
        if (prepared.length === 0) return [];
        const target = targetContainerId ? findBlockById(state.document.blocks, targetContainerId) : null;
        if (target && Array.isArray(target.data?.blocks)) {
            target.data.blocks.push(...prepared);
        } else {
            state.document.blocks.push(...prepared);
        }
        const newIds = prepared.map((b) => b.id);
        state.selectedIds = newIds;
        state.selectedId = newIds[newIds.length - 1] ?? null;
        markFullSync();
        pushHistory();
        return newIds;
    }

    function pasteStyleMode(targetIds: string[], mode: PasteStyleMode = 'all'): boolean {
        if (state.readOnly || !internalStylesClipboard?.style || targetIds.length === 0) return false;
        const targetBp = activeBreakpoint();
        const sourceBp = internalStylesClipboard.sourceBreakpoint ?? 'base';
        let changed = false;
        for (const id of targetIds) {
            const blk = findBlockById(state.document.blocks, id);
            if (!blk || isLocked(blk, 'move')) continue;
            const merged = mergePastedStyles(
                blk.data?.style as Record<string, any> | undefined,
                internalStylesClipboard.style,
                mode,
                targetBp,
                sourceBp,
            );
            blk.data = { ...(blk.data ?? {}), style: merged };
            changed = true;
        }
        if (changed) {
            markFullSync();
            pushHistory();
        }
        return changed;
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
        setMultiSelection,
        moveBlocksDelta,
        rotateBlocks,
        rotateBlocksAroundCenter,
        bringToFront,
        bringForward,
        sendBackward,
        sendToBack,
        lockBlock,
        unlockBlock,
        lockBlocks,
        unlockBlocks,
        toggleLockBlocks,
        alignBlocks,
        distributeBlocks,
        groupBlocks,
        ungroupBlock,
        updateGroup,
        deleteBlocks,
        duplicateBlocks,
        duplicateBlocksWithOffset,
        duplicateGroup,
        detachInstance,
        toggleHidden,
        duplicateBlock,
        moveBlock,
        moveBlockRelative,
        dropBlockWithTransform,
        dropBlockInGridCell,
        replaceBlock,
        updateField,
        updateStyle,
        updateStylesBatch,
        applyColumnProportions,
        resizeAdjacentColumns,
        resetBreakpointStyles,
        copyBreakpointStyles,
        applyStylePreset,
        adjustZIndex,
        convertLayout,
        copyBlock,
        pasteBlock,
        copyBlocks,
        pasteBlocks,
        pasteStyleMode,
        copyStyle,
        pasteStyle,
        undo,
        redo,
        pushHistory,
    };
}
