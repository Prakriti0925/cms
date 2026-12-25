import { reactive } from 'vue';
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
    });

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

    function pushHistory(): void {
        const snapshot = cloneBlocks(state.document.blocks);
        if (state.historyIndex >= 0 && JSON.stringify(state.history[state.historyIndex]) === JSON.stringify(snapshot)) {
            return;
        }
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
        return state.document.blocks.find((b) => b.id === state.selectedId) ?? null;
    }

    function addBlock(type: string, position?: number): void {
        if (state.readOnly) return;
        const def = state.bootstrap?.widgets.find((w) => w.type === type);
        if (!def) return;
        const node: BlockNode = {
            id: makeUuid(),
            type: def.type,
            schema_version: def.schema_version || 1,
            data: JSON.parse(JSON.stringify(def.default_data || {})),
        };
        const idx = typeof position === 'number'
            ? Math.max(0, Math.min(position, state.document.blocks.length))
            : state.document.blocks.length;
        state.document.blocks.splice(idx, 0, node);
        state.selectedId = node.id;
        state.inspectorOpen = true;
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
        const idx = state.document.blocks.findIndex((b) => b.id === id);
        if (idx === -1 || isLocked(state.document.blocks[idx], 'delete')) return;
        state.document.blocks.splice(idx, 1);
        if (state.selectedId === id) {
            state.selectedId = state.document.blocks[Math.max(0, idx - 1)]?.id ?? null;
        }
        pushHistory();
    }

    function duplicateBlock(id: string): void {
        if (state.readOnly) return;
        const idx = state.document.blocks.findIndex((b) => b.id === id);
        if (idx === -1) return;
        const copy: BlockNode = JSON.parse(JSON.stringify(state.document.blocks[idx]));
        copy.id = makeUuid();
        state.document.blocks.splice(idx + 1, 0, copy);
        state.selectedId = copy.id;
        pushHistory();
    }

    function moveBlock(id: string, toIndex: number): void {
        if (state.readOnly) return;
        const from = state.document.blocks.findIndex((b) => b.id === id);
        if (from === -1 || isLocked(state.document.blocks[from], 'move')) return;
        const clamped = Math.max(0, Math.min(toIndex, state.document.blocks.length - 1));
        if (from === clamped) return;
        const [item] = state.document.blocks.splice(from, 1);
        state.document.blocks.splice(clamped, 0, item);
        pushHistory();
    }

    function updateField(id: string, field: string, value: unknown): void {
        if (state.readOnly) return;
        const blk = state.document.blocks.find((b) => b.id === id);
        if (!blk || (blk.preset_id && blk.sync_mode === 'linked')) return;
        blk.data[field] = value;
        pushHistory();
    }

    function updateStyle(id: string, prop: string, value: string): void {
        if (state.readOnly) return;
        const blk = state.document.blocks.find((b) => b.id === id);
        if (!blk || isLocked(blk, 'content_only')) return;
        const bp = activeBreakpoint();
        const st = state.styleState;
        const style = (blk.data.style && typeof blk.data.style === 'object' ? blk.data.style : {}) as Record<string, any>;
        style[bp] = style[bp] && typeof style[bp] === 'object' ? style[bp] : {};
        style[bp][st] = style[bp][st] && typeof style[bp][st] === 'object' ? style[bp][st] : {};
        style[bp][st][prop] = value;
        blk.data.style = style;
        pushHistory();
    }

    function undo(): void {
        if (state.readOnly || state.historyIndex <= 0) return;
        state.historyIndex--;
        state.document.blocks = cloneBlocks(state.history[state.historyIndex]);
    }

    function redo(): void {
        if (state.readOnly || state.historyIndex >= state.history.length - 1) return;
        state.historyIndex++;
        state.document.blocks = cloneBlocks(state.history[state.historyIndex]);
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
        undo,
        redo,
        pushHistory,
    };
}
