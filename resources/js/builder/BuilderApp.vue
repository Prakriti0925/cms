<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import BlockInspector from './BlockInspector.vue';
import BuilderTopBar from './BuilderTopBar.vue';
import CanvasViewport from './CanvasViewport.vue';
import { focusFirstIn, trapFocusKeydown } from './focusTrap';
import OutlineTree from './OutlineTree.vue';
import ComponentLibraryPanel, { type ReusableComponentItem } from './ComponentLibraryPanel.vue';
import DesignSystemPanel, { type DesignTokens } from './DesignSystemPanel.vue';
import DiagnosticsDashboard from './DiagnosticsDashboard.vue';
import StyleLibraryModal from './StyleLibraryModal.vue';
import PageSettingsPanel from './PageSettingsPanel.vue';
import TemplateLibraryModal from './TemplateLibraryModal.vue';
import WidgetLibrary from './WidgetLibrary.vue';
import type { ProTemplateDefinition } from './types';
import { createBuilderStore } from './store';
import { computeEqualDistributionGaps, type BlockGeometry } from './geometryEngine';
import { findBlockById, findBlockLocation } from './tree';
import {
    BRIDGE_CHANNEL,
    BRIDGE_PROTOCOL_VERSION,
    createBridgeMessage,
    isTrustedCanvasMessage,
} from './protocol';
import type {
    BuilderBootstrap,
    BuilderErrorEnvelope,
    BuilderRenderResponse,
    CanvasBridgeMessage,
    WidgetDefinition,
} from './types';

const props = defineProps<{
    bootstrapUrl: string;
    csrfToken: string;
    initialBootstrap?: BuilderBootstrap | null;
}>();

const store = createBuilderStore();
const { state } = store;

const canvasViewportRef = ref<{ getIframe: () => HTMLIFrameElement | null } | null>(null);
const canvasFrame = computed(() => canvasViewportRef.value?.getIframe() ?? null);
const sidebarRef = ref<HTMLElement | null>(null);
const sidebarHeight = ref<number | null>(null);
const containerWidth = ref(500);
const widgetSearch = ref('');
const designTokens = ref<DesignTokens>({ colors: {}, spacing: {}, radii: {}, shadows: {} });
const reusableComponents = ref<ReusableComponentItem[]>([]);
const componentsLoading = ref(false);

async function loadReusableComponents(): Promise<void> {
    componentsLoading.value = true;
    try {
        const res = await fetch('/admin/api/builder/components', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (res.ok) {
            const json = await res.json();
            reusableComponents.value = Array.isArray(json?.components) ? json.components : [];
        }
    } finally {
        componentsLoading.value = false;
    }
}

function openComponentsTab(): void {
    state.leftTab = 'components';
    state.inspectorOpen = false;
    void loadReusableComponents();
}

function insertReusableComponent(item: ReusableComponentItem): void {
    const blk = store.addBlock(item.block_type, undefined, undefined, undefined);
    if (blk) {
        blk.preset_id = item.id;
        blk.sync_mode = item.sync_mode === 'linked' ? 'linked' : 'detached';
        blk.data = JSON.parse(JSON.stringify(item.data ?? {}));
        store.pushHistory();
    }
}

async function deleteReusableComponent(item: ReusableComponentItem): Promise<void> {
    const res = await fetch(`/admin/api/builder/components/${item.id}`, {
        method: 'DELETE',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': props.csrfToken },
        credentials: 'same-origin',
    });
    if (res.ok) {
        reusableComponents.value = reusableComponents.value.filter((c) => c.id !== item.id);
    }
}
const designSystemModalOpen = ref(false);
const diagnosticsModalOpen = ref(false);
const styleLibraryModalOpen = ref(false);
const designTokensLoaded = ref(false);
const designTokensDirty = ref(false);
const designTokensSaving = ref(false);
const designTokensMessage = ref('');
const designTokensError = ref('');

async function loadDesignTokens(): Promise<void> {
    if (designTokensLoaded.value) return;
    try {
        const res = await fetch('/admin/api/builder/design-system', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!res.ok) return;
        const json = await res.json();
        if (json?.tokens) {
            designTokens.value = {
                colors: json.tokens.colors ?? {},
                spacing: json.tokens.spacing ?? {},
                radii: json.tokens.radii ?? {},
                shadows: json.tokens.shadows ?? {},
            };
            designTokensLoaded.value = true;
        }
    } catch {
        designTokensError.value = 'Unable to load design tokens.';
    }
}

async function saveDesignTokens(): Promise<void> {
    designTokensSaving.value = true;
    designTokensError.value = '';
    designTokensMessage.value = '';
    try {
        const res = await fetch('/admin/api/builder/design-system', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': props.csrfToken,
            },
            credentials: 'same-origin',
            body: JSON.stringify({ tokens: designTokens.value }),
        });
        if (!res.ok) {
            let serverMsg = res.status === 403 ? 'Only Administrators can save global tokens.' : `Save failed (HTTP ${res.status}).`;
            try {
                const errJson = await res.json();
                if (typeof errJson?.message === 'string' && errJson.message.trim() !== '') {
                    serverMsg = errJson.message;
                }
            } catch {
                // ignore non-JSON error body
            }
            designTokensError.value = serverMsg;
            return;
        }
        const json = await res.json();
        if (json?.tokens) {
            designTokens.value = {
                colors: json.tokens.colors ?? {},
                spacing: json.tokens.spacing ?? {},
                radii: json.tokens.radii ?? {},
                shadows: json.tokens.shadows ?? {},
            };
        }
        designTokensDirty.value = false;
        designTokensMessage.value = 'Design tokens saved.';
        await syncCanvas(true);
    } catch (err) {
        designTokensError.value = err instanceof Error ? err.message : 'Network error while saving design tokens.';
    } finally {
        designTokensSaving.value = false;
    }
}

function openDesignSystemModal(): void {
    designSystemModalOpen.value = true;
    void loadDesignTokens();
}
const selectedCategory = ref('all');
const draggingType = ref<string | null>(null);
const outlineDragId = ref<string | null>(null);
const outlineDragOverId = ref<string | null>(null);
const outlineDragOverMode = ref<'before' | 'after' | 'inside' | null>(null);
const libraryModalOpen = ref(false);

function insertProTemplate(template: ProTemplateDefinition): void {
    store.insertBlocks(template.blocks);
    openInspector('block');
    libraryModalOpen.value = false;
    state.statusMessage = `Inserted ${template.name}`;
}
const rightPaneMode = ref<'page' | 'block'>('block');
const saveMenuOpen = ref(false);
const saveMenuButton = ref<HTMLButtonElement | null>(null);
const saveMenuPos = ref({ top: 0, right: 0 });

function toggleSaveMenu(rect?: DOMRect | null): void {
    if (saveMenuOpen.value) {
        saveMenuOpen.value = false;
        return;
    }
    const targetRect = rect ?? saveMenuButton.value?.getBoundingClientRect();
    if (targetRect) {
        saveMenuPos.value = {
            top: Math.round(targetRect.bottom + 6),
            right: Math.round(window.innerWidth - targetRect.right),
        };
    }
    saveMenuOpen.value = true;
}

function openInspector(mode: 'page' | 'block' = 'block'): void {
    rightPaneMode.value = mode;
    state.leftDrawerOpen = true;
    state.leftTab = 'inspector';
    state.inspectorOpen = true;
}

const licenseNotice = ref('');

const categories = computed(() => {
    const all = state.bootstrap?.widgets ?? [];
    return ['all', ...Array.from(new Set(all.map((w) => w.category)))];
});

const canUndo = computed(() => !state.readOnly && state.historyIndex > 0);
const canRedo = computed(() => !state.readOnly && state.historyIndex < state.history.length - 1);
const selectedBlock = computed(() => store.selectedBlock());
const selectedWidget = computed(() => {
    const blk = selectedBlock.value;
    if (!blk || !state.bootstrap) return null;
    return state.bootstrap.widgets.find((w) => w.type === blk.type) ?? null;
});

const entitledProducts = computed(() => new Set(state.bootstrap?.entitlements ?? []));

function isWidgetLocked(widget: WidgetDefinition): boolean {
    return Boolean(widget.requires_product) && !entitledProducts.value.has(widget.requires_product as string);
}

const hasLockedProWidgets = computed(() => (state.bootstrap?.widgets ?? []).some((widget) => isWidgetLocked(widget)));

function addWidget(widget: WidgetDefinition): void {
    if (isWidgetLocked(widget)) {
        licenseNotice.value = `${widget.label} requires the ${widget.requires_product} license. Activate it to add this Pro widget.`;
        return;
    }

    licenseNotice.value = '';
    store.addBlock(widget.type);
    openInspector('block');
}

function onOutlineDragStart(event: DragEvent, blockId: string): void {
    if (state.readOnly) {
        event.preventDefault();
        return;
    }

    outlineDragId.value = blockId;
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', blockId);
    }
}

function onOutlineDragOver(blockId: string, mode: 'before' | 'after' | 'inside' = 'before'): void {
    if (outlineDragId.value && outlineDragId.value !== blockId) {
        outlineDragOverId.value = blockId;
        outlineDragOverMode.value = mode;
    }
}

function onOutlineDrop(blockId: string, mode: 'before' | 'after' | 'inside' = 'before'): void {
    const draggedId = outlineDragId.value;
    outlineDragId.value = null;
    outlineDragOverId.value = null;
    outlineDragOverMode.value = null;

    if (!draggedId || draggedId === blockId) return;
    store.moveBlockRelative(draggedId, blockId, mode);
}

function onOutlineDropRoot(): void {
    const draggedId = outlineDragId.value;
    outlineDragId.value = null;
    outlineDragOverId.value = null;
    outlineDragOverMode.value = null;
    if (!draggedId) return;
    store.moveBlock(draggedId, state.document.blocks.length, null, 0);
}

function onOutlineDragEnd(): void {
    outlineDragId.value = null;
    outlineDragOverId.value = null;
    outlineDragOverMode.value = null;
}

const filteredWidgets = computed(() => {
    const all = state.bootstrap?.widgets ?? [];
    const byCat = selectedCategory.value === 'all' ? all : all.filter((w) => w.category === selectedCategory.value);
    const q = widgetSearch.value.trim().toLowerCase();
    if (!q) return byCat;
    return byCat.filter(
        (w) =>
            w.label.toLowerCase().includes(q) ||
            w.type.toLowerCase().includes(q) ||
            w.category.toLowerCase().includes(q) ||
            w.keywords.some((k) => k.toLowerCase().includes(q)),
    );
});

const devicePresetId = ref<string>('desktop');
const customViewportWidth = ref<number | null>(null);

function handleSelectDevice(payload: { id: string; width: number; viewport: Viewport }): void {
    devicePresetId.value = payload.id;
    customViewportWidth.value = payload.id === 'desktop' ? null : payload.width;
    state.viewport = payload.viewport;
}

const targetWidth = computed(() => {
    if (customViewportWidth.value !== null) return customViewportWidth.value;
    if (state.viewport === 'mobile') return 390;
    if (state.viewport === 'tablet') return 768;
    return Math.max(320, Math.round(containerWidth.value));
});
const scaleFactor = computed(() =>
    state.viewport === 'desktop' && customViewportWidth.value === null
        ? 1
        : Math.min(1, Math.max(320, containerWidth.value) / targetWidth.value),
);
const workspaceColumns = computed(() => {
    const columns: string[] = [];
    if (state.leftDrawerOpen) columns.push(state.leftTab === 'inspector' ? '304px' : '220px');
    columns.push('minmax(0, 1fr)');
    return columns.join(' ');
});

let renderTimer: number | null = null;
let resizeObserver: ResizeObserver | null = null;
let sidebarObserver: ResizeObserver | null = null;
let renderSequence = 0;
let documentMutationVersion = 0;
let lockTimer: number | null = null;
let isHydrating = true;
let initialSyncDispatched = false;
let autosaveTimer: number | null = null;

class BuilderApiError extends Error {
    constructor(
        public readonly status: number,
        public readonly code: string,
        message: string,
        public readonly documentRevision: number | null = null,
    ) {
        super(message);
        this.name = 'BuilderApiError';
    }
}

async function apiJson<T>(url: string, method: 'GET' | 'POST' = 'GET', body?: unknown): Promise<T> {
    const res = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': props.csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: body !== undefined ? JSON.stringify(body) : undefined,
    });

    const text = await res.text().catch(() => '');
    let data: unknown = null;
    try {
        data = text ? JSON.parse(text) : null;
    } catch {
        data = null;
    }

    if (!res.ok) {
        const envelope = data as (Partial<BuilderErrorEnvelope> & { documentRevision?: unknown }) | null;
        const payload = data as { message?: string; errors?: Record<string, unknown> } | null;
        const code = envelope?.error?.code ?? (payload?.errors ? 'validation_failed' : 'http_error');
        const message = envelope?.error?.message ?? payload?.message ?? `HTTP ${res.status}`;
        const documentRevision = typeof envelope?.documentRevision === 'number' ? envelope.documentRevision : null;
        console.error('[CMS Builder API]', method, url, res.status, data);
        throw new BuilderApiError(res.status, code, message, documentRevision);
    }

    if (data === null) {
        throw new Error('The server returned an invalid JSON response.');
    }

    return data as T;
}

function previewOrderOnCanvas(): void {
    const frame = canvasFrame.value;
    if (!state.bootstrap || !frame?.contentWindow) return;

    const requestId = String(++renderSequence);

    frame.contentWindow.postMessage(
        createBridgeMessage({
            channel: BRIDGE_CHANNEL,
            protocolVersion: BRIDGE_PROTOCOL_VERSION,
            type: 'sync',
            requestId,
            documentRevision: state.documentRevision,
            payload: {
                full: false,
                order: state.document.blocks.map((block) => block.id),
                selectedBlockId: state.selectedId,
                mode: state.mode,
            },
            error: null,
        }),
        window.location.origin,
    );
}

async function syncCanvas(forceFull = false): Promise<void> {
    const frame = canvasFrame.value;
    if (!state.bootstrap || !frame?.contentWindow) return;

    if (renderTimer !== null) {
        window.clearTimeout(renderTimer);
        renderTimer = null;
    }

    const sequence = ++renderSequence;
    const requestId = String(sequence);

    const fragmentUrl = state.bootstrap.urls.render_fragment;
    const patchBlockId = !forceFull && !state.forceFullSync ? state.pendingPatchBlockId : null;
    state.pendingPatchBlockId = null;
    state.forceFullSync = false;

    if (patchBlockId && fragmentUrl) {
        try {
            const res = await apiJson<BuilderRenderResponse>(fragmentUrl, 'POST', {
                document: state.document,
                editor_mode: state.mode === 'edit',
                block_id: patchBlockId,
                document_revision: state.documentRevision,
                request_id: requestId,
            });

            if (sequence !== renderSequence) return;
            if (res.protocolVersion !== BRIDGE_PROTOCOL_VERSION || res.requestId !== requestId) {
                throw new Error('The fragment response does not match the active protocol request.');
            }

            const fragmentHtml = res.payload?.html ?? res.html;
            if (typeof fragmentHtml !== 'string') {
                throw new Error('Invalid fragment HTML payload.');
            }

            frame.contentWindow?.postMessage(
                createBridgeMessage({
                    channel: BRIDGE_CHANNEL,
                    protocolVersion: BRIDGE_PROTOCOL_VERSION,
                    type: 'sync',
                    requestId,
                    documentRevision: res.documentRevision,
                    payload: {
                        full: false,
                        blocks: { [patchBlockId]: fragmentHtml },
                        css: res.payload?.css ?? res.css,
                        selectedBlockId: state.selectedId,
                        mode: state.mode,
                        order: state.document.blocks.map((block) => block.id),
                    },
                    error: null,
                }),
                window.location.origin,
            );
            return;
        } catch {
            if (sequence !== renderSequence) return;
            // Safe fallback to full render if fragment patching fails
        }
    }

    try {
        const res = await apiJson<BuilderRenderResponse>(state.bootstrap.urls.render, 'POST', {
            document: state.document,
            editor_mode: state.mode === 'edit',
            document_revision: state.documentRevision,
            request_id: requestId,
        });

        // Discard a response that belongs to an older document snapshot. This
        // covers fast typing and mode changes that were queued concurrently.
        if (sequence !== renderSequence) return;
        if (res.protocolVersion !== BRIDGE_PROTOCOL_VERSION || res.requestId !== requestId) {
            throw new Error('The render response does not match the active protocol request.');
        }

        frame.contentWindow?.postMessage(
            createBridgeMessage({
                channel: BRIDGE_CHANNEL,
                protocolVersion: BRIDGE_PROTOCOL_VERSION,
                type: 'sync',
                requestId,
                documentRevision: res.documentRevision,
                payload: {
                    full: true,
                    html: res.payload?.html ?? res.html,
                    css: res.payload?.css ?? res.css,
                    selectedBlockId: state.selectedId,
                    mode: state.mode,
                    order: state.document.blocks.map((block) => block.id),
                },
                error: null,
            }),
            window.location.origin,
        );
    } catch (err) {
        if (sequence !== renderSequence) return;

        const code = err instanceof BuilderApiError ? err.code : 'render_failed';
        const message = err instanceof Error ? err.message : 'Render failed';
        state.statusMessage = 'Render error: ' + message;
        frame.contentWindow?.postMessage(
            createBridgeMessage({
                channel: BRIDGE_CHANNEL,
                protocolVersion: BRIDGE_PROTOCOL_VERSION,
                type: 'error',
                requestId,
                documentRevision: state.documentRevision,
                payload: {},
                error: { code, message },
            }),
            window.location.origin,
        );
    }
}

function postSelectionToCanvas(blockId: string | null): void {
    const frame = canvasFrame.value;
    if (!state.bootstrap || !frame?.contentWindow) return;

    frame.contentWindow.postMessage(
        createBridgeMessage({
            channel: BRIDGE_CHANNEL,
            protocolVersion: BRIDGE_PROTOCOL_VERSION,
            type: 'select',
            requestId: String(++renderSequence),
            documentRevision: state.documentRevision,
            payload: {
                selectedBlockId: blockId,
            },
            error: null,
        }),
        window.location.origin,
    );
}

const recoverySnapshot = ref<{ blocks: unknown[]; savedAt: string } | null>(null);

function recoveryStorageKey(): string | null {
    const pageId = state.bootstrap?.page.id;
    return pageId ? `cms_builder_recovery_${pageId}` : null;
}

function saveLocalRecovery(): void {
    const key = recoveryStorageKey();
    if (!key || !state.dirty) return;
    try {
        localStorage.setItem(key, JSON.stringify({
            documentRevision: state.documentRevision,
            blocks: state.document.blocks,
            savedAt: new Date().toISOString(),
        }));
    } catch {
        // Ignore storage quota errors
    }
}

function clearLocalRecovery(): void {
    const key = recoveryStorageKey();
    recoverySnapshot.value = null;
    if (!key) return;
    try {
        localStorage.removeItem(key);
    } catch {
        // Ignore storage errors
    }
}

function checkLocalRecovery(): void {
    const key = recoveryStorageKey();
    if (!key) return;
    try {
        const raw = localStorage.getItem(key);
        if (!raw) return;
        const parsed = JSON.parse(raw) as { documentRevision?: number; blocks?: unknown[]; savedAt?: string };
        if (
            Array.isArray(parsed.blocks) &&
            parsed.documentRevision === state.documentRevision &&
            JSON.stringify(parsed.blocks) !== JSON.stringify(state.document.blocks)
        ) {
            recoverySnapshot.value = {
                blocks: parsed.blocks,
                savedAt: parsed.savedAt || '',
            };
        } else {
            localStorage.removeItem(key);
        }
    } catch {
        // Ignore corrupt storage
    }
}

function restoreLocalRecovery(): void {
    if (!recoverySnapshot.value || state.readOnly) return;
    state.document.blocks = JSON.parse(JSON.stringify(recoverySnapshot.value.blocks));
    store.pushHistory();
    recoverySnapshot.value = null;
    state.statusMessage = 'Restored unsaved local draft';
}

function handleBeforeUnload(event: BeforeUnloadEvent): void {
    if (!state.dirty) return;
    event.preventDefault();
    event.returnValue = '';
}

function scheduleSync(): void {
    if (isHydrating) return;
    documentMutationVersion++;
    if (renderTimer !== null) window.clearTimeout(renderTimer);
    renderTimer = window.setTimeout(() => void syncCanvas(), 120);
    saveLocalRecovery();
    // Sync blocks back to Filament CreatePage/EditPage Livewire form state
    const lw = (window as any).Livewire;
    if (lw && typeof lw.dispatch === 'function') {
        lw.dispatch('builder-blocks-updated', {
            blocks: JSON.parse(JSON.stringify(state.document.blocks)),
            schemaVersion: state.document.schema_version,
        });
    }
}

function onCanvasIframeLoad(): void {
    if (initialSyncDispatched) return;
    initialSyncDispatched = true;
    isHydrating = false;
    void syncCanvas(true);
}

watch(() => state.document.blocks, scheduleSync, { deep: true });
watch(() => state.mode, () => void syncCanvas(true));
watch(() => state.selectedId, (id) => postSelectionToCanvas(id));

function handleMutationError(error: unknown): void {
    if (error instanceof BuilderApiError) {
        if (error.status === 423) {
            state.readOnly = true;
            state.lockToken = null;
            state.mode = 'preview';
        }
        if (error.status === 409) {
            state.conflict = true;
            state.conflictRevision = error.documentRevision;
        }
        state.statusMessage = error.message;
        return;
    }
    state.statusMessage = error instanceof Error ? error.message : 'Request failed.';
}

let reloadingAfterLock = false;

async function heartbeatLock(): Promise<void> {
    if (!state.bootstrap || reloadingAfterLock) return;
    try {
        const res = await apiJson<{
            acquired: boolean;
            token: string;
            owner_name: string | null;
            expires_at: string | null;
            ttl_seconds: number;
        }>(state.bootstrap.urls.lock_heartbeat, 'POST', { lock_token: state.lockToken });
        const wasReadOnly = state.readOnly;
        state.lockToken = res.token;
        state.lockOwnerName = res.owner_name || '';

        if (wasReadOnly) {
            reloadingAfterLock = true;
            try {
                const latest = await apiJson<BuilderBootstrap>(props.bootstrapUrl);
                store.init(latest);
                state.lockToken = latest.lock?.token ?? res.token;
                state.readOnly = false;
                state.mode = 'edit';
                state.statusMessage = `Edit lock acquired — synced latest draft v${state.documentRevision}`;
                checkLocalRecovery();
                await syncCanvas(true);
            } catch (refreshError) {
                state.readOnly = true;
                state.mode = 'preview';
                state.statusMessage = 'Lock acquired, but failed to load latest draft: ' +
                    (refreshError instanceof Error ? refreshError.message : 'network error');
            } finally {
                reloadingAfterLock = false;
            }
            return;
        }

        state.readOnly = false;
        state.bootstrap.lock.acquired = true;
    } catch (error) {
        if (error instanceof BuilderApiError && error.status === 423) {
            state.readOnly = true;
            state.lockToken = null;
            state.mode = 'preview';
            state.statusMessage = error.message;
        }
    }
}

const confirmDialogRef = ref<HTMLElement | null>(null);
let previouslyFocusedEl: HTMLElement | null = null;

const confirmDialog = ref<{
    title: string;
    message: string;
    confirmLabel: string;
    inputValue?: string;
    inputPlaceholder?: string;
    onConfirm: (value?: string) => void;
} | null>(null);

watch(confirmDialog, (next, prev) => {
    if (next && !prev) {
        previouslyFocusedEl = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        void nextTick(() => focusFirstIn(confirmDialogRef.value));
    } else if (!next && prev) {
        const target = previouslyFocusedEl;
        previouslyFocusedEl = null;
        if (target && document.contains(target)) {
            void nextTick(() => target.focus());
        }
    }
});

const replaceModal = ref<{ blockId: string; currentType: string } | null>(null);
const replaceSearch = ref('');

const saveComponentModal = ref<{
    blockId: string;
    blockType: string;
    name: string;
    syncMode: 'linked' | 'copy';
    error: string;
    saving: boolean;
} | null>(null);

function openSaveComponentModal(blockId: string): void {
    const blk = findBlockById(state.document.blocks, blockId);
    if (!blk || state.readOnly) return;
    const defaultName = typeof blk.data?._label === 'string' && blk.data._label.trim() !== ''
        ? blk.data._label.trim()
        : `${blk.type.replace(/_/g, ' ')} component`;
    saveComponentModal.value = {
        blockId: blk.id,
        blockType: blk.type,
        name: defaultName,
        syncMode: 'linked',
        error: '',
        saving: false,
    };
}

async function submitSaveComponent(): Promise<void> {
    const modal = saveComponentModal.value;
    if (!modal || !state.bootstrap || modal.saving) return;
    const trimmed = modal.name.trim();
    if (trimmed.length < 2) {
        modal.error = 'Component name must be at least 2 characters.';
        return;
    }
    if (reusableComponents.value.some((c) => c.name.toLowerCase() === trimmed.toLowerCase())) {
        modal.error = 'A component with this name already exists.';
        return;
    }
    const blk = findBlockById(state.document.blocks, modal.blockId);
    if (!blk) {
        modal.error = 'Selected block no longer exists.';
        return;
    }
    modal.saving = true;
    modal.error = '';
    try {
        await apiJson(state.bootstrap.urls.presets, 'POST', {
            name: trimmed,
            block_type: blk.type,
            schema_version: blk.schema_version ?? 1,
            sync_mode: modal.syncMode,
            data: JSON.parse(JSON.stringify(blk.data ?? {})),
        });
        saveComponentModal.value = null;
        state.statusMessage = `Saved "${trimmed}" to Component Library`;
        await loadReusableComponents();
    } catch (err) {
        modal.error = err instanceof Error ? err.message : 'Failed to save component.';
    } finally {
        if (saveComponentModal.value) saveComponentModal.value.saving = false;
    }
}

const filteredReplaceWidgets = computed(() => {
    const all = state.bootstrap?.widgets ?? [];
    const q = replaceSearch.value.trim().toLowerCase();
    return all.filter((w) => {
        if (replaceModal.value && w.type === replaceModal.value.currentType) return false;
        if (!q) return true;
        return (
            w.label.toLowerCase().includes(q) ||
            w.type.toLowerCase().includes(q) ||
            w.category.toLowerCase().includes(q)
        );
    });
});

function isReplaceCompatible(targetType: string): boolean {
    if (!replaceModal.value) return false;
    const all = state.bootstrap?.widgets ?? [];
    const cur = all.find((w) => w.type === replaceModal.value?.currentType);
    const nxt = all.find((w) => w.type === targetType);
    if (!cur || !nxt) return false;
    return cur.category === nxt.category;
}

function confirmReplaceWidget(newType: string): void {
    const modal = replaceModal.value;
    if (!modal) return;
    const apply = () => {
        const ok = store.replaceBlock(modal.blockId, newType);
        state.statusMessage = ok ? `Replaced ${modal.currentType} with ${newType}` : `Could not replace with ${newType}`;
        replaceModal.value = null;
        replaceSearch.value = '';
    };
    if (!isReplaceCompatible(newType)) {
        replaceModal.value = null;
        requestConfirm(
            'Incompatible Widget Replacement',
            `Replacing "${modal.currentType}" with "${newType}" will reset widget-specific content fields. Responsive styles, classes, and block ID will be preserved.`,
            'Replace Anyway',
            apply,
        );
        return;
    }
    apply();
}

function handleBatchDistribute(ids: string[], axis: 'horizontal' | 'vertical'): void {
    const doc = canvasFrame.value?.contentDocument;
    if (doc && ids.length >= 2) {
        const items: BlockGeometry[] = [];
        for (const id of ids) {
            const el = doc.querySelector(`[data-cms-block-id="${CSS.escape(id)}"]`);
            if (el) {
                const r = el.getBoundingClientRect();
                items.push({ id, left: r.left, top: r.top, width: r.width, height: r.height });
            }
        }
        if (items.length >= 2) {
            const plan = computeEqualDistributionGaps(items, axis, 16);
            store.distributeBlocks(plan.orderedIds, axis, `${plan.gapPx}px`);
            return;
        }
    }
    store.distributeBlocks(ids, axis, '24px');
}

function requestConfirm(title: string, message: string, confirmLabel: string, onConfirm: () => void): void {
    confirmDialog.value = { title, message, confirmLabel, onConfirm };
}

function requestPrompt(title: string, message: string, defaultValue: string, confirmLabel: string, onConfirm: (value: string) => void): void {
    confirmDialog.value = {
        title,
        message,
        confirmLabel,
        inputValue: defaultValue,
        inputPlaceholder: defaultValue,
        onConfirm: (val) => {
            const trimmed = (val ?? '').trim();
            if (trimmed) onConfirm(trimmed);
        },
    };
}

function runConfirmedAction(): void {
    const dialog = confirmDialog.value;
    confirmDialog.value = null;
    if (dialog) dialog.onConfirm(dialog.inputValue);
}

async function performReloadLatestDraft(): Promise<void> {
    if (!state.bootstrap || state.loadingLatest || state.saving) return;

    state.loadingLatest = true;
    try {
        const data = await apiJson<BuilderBootstrap>(props.bootstrapUrl);
        store.init(data);
        clearLocalRecovery();
        rightPaneMode.value = 'block';
        state.statusMessage = state.readOnly
            ? `${state.lockOwnerName || 'Another editor'} is editing this page.`
            : `Loaded latest draft v${state.documentRevision}`;
        await syncCanvas(true);
    } catch (error) {
        state.statusMessage = 'Could not reload the latest draft: ' +
            (error instanceof Error ? error.message : 'request failed');
    } finally {
        state.loadingLatest = false;
    }
}

async function reloadLatestDraft(): Promise<void> {
    if (!state.bootstrap || state.loadingLatest || state.saving) return;
    if (state.dirty) {
        requestConfirm(
            'Reload latest draft?',
            'Your local unsaved changes will be discarded and replaced with the latest server draft.',
            'Discard & Reload',
            () => void performReloadLatestDraft(),
        );
        return;
    }
    await performReloadLatestDraft();
}

async function saveDraft(): Promise<void> {
    if (!state.bootstrap || state.saving) return;
    if (state.readOnly) {
        state.statusMessage = `${state.lockOwnerName || 'Another editor'} is editing this page.`;
        return;
    }
    const savingMutationVersion = documentMutationVersion;
    state.saving = true;
    try {
        const res = await apiJson<{ revision_version: number; saved_at: string; document_revision?: number }>(
            state.bootstrap.urls.draft,
            'POST',
            {
                ...state.bootstrap.page,
                document: state.document,
                document_revision: state.documentRevision,
                lock_token: state.lockToken,
            },
        );
        if (Number.isInteger(res.document_revision)) {
            state.documentRevision = res.document_revision as number;
        }
        if (documentMutationVersion === savingMutationVersion) {
            state.dirty = false;
            clearLocalRecovery();
        } else {
            saveLocalRecovery();
        }
        state.conflict = false;
        state.conflictRevision = null;
        state.statusMessage = `Draft v${res.revision_version} saved at ${res.saved_at}`;
    } catch (error) {
        handleMutationError(error);
    } finally {
        state.saving = false;
    }
}

async function saveSelectedAsTemplate(): Promise<void> {
    if (!state.bootstrap || !selectedBlock.value) return;
    const defaultName = `${selectedWidget.value?.label ?? selectedBlock.value.type} Preset`;
    const blockSnapshot = selectedBlock.value;
    requestPrompt(
        'Save block as reusable preset',
        'Enter a name for this reusable preset:',
        defaultName,
        'Save Preset',
        async (name) => {
            if (!state.bootstrap) return;
            const res = await apiJson<{ name: string }>(state.bootstrap.urls.presets, 'POST', {
                name,
                block: blockSnapshot,
            });
            state.statusMessage = `Saved preset: ${res.name}`;
        },
    );
}

async function restoreRevision(revisionId: number): Promise<void> {
    if (!state.bootstrap) return;
    requestConfirm(
        'Restore revision?',
        'Load this revision into the canvas? You can undo this change before saving.',
        'Restore Revision',
        async () => {
            if (!state.bootstrap) return;
            const res = await apiJson<{ title: string; version: number; document: typeof state.document }>(
                `${state.bootstrap.urls.restore_base}/${revisionId}/restore`,
                'POST',
            );
            state.bootstrap.page.title = res.title;
            state.document = res.document;
            state.selectedId = null;
            store.pushHistory();
            state.statusMessage = `Loaded revision v${res.version}`;
        },
    );
}

function applyRawJson(event: Event): void {
    if (!selectedBlock.value) return;
    try {
        const parsed = JSON.parse((event.target as HTMLTextAreaElement).value);
        if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
            selectedBlock.value.data = parsed;
            store.pushHistory();
        }
    } catch {
        state.statusMessage = 'Invalid JSON: block data must be valid JSON.';
    }
}

async function openPublishChecklist(): Promise<void> {
    if (!state.bootstrap) return;
    if (state.readOnly) {
        state.statusMessage = `${state.lockOwnerName || 'Another editor'} is editing this page.`;
        return;
    }
    try {
        const res = await apiJson<{ issues: typeof state.healthIssues }>(state.bootstrap.urls.publish, 'POST', {
            ...state.bootstrap.page,
            document: state.document,
            lock_token: state.lockToken,
            check_only: true,
        });
        state.healthIssues = res.issues;
        state.healthDrawerOpen = true;
    } catch (error) {
        handleMutationError(error);
    }
}

async function confirmPublish(): Promise<void> {
    if (!state.bootstrap) return;
    if (state.readOnly) {
        state.statusMessage = `${state.lockOwnerName || 'Another editor'} is editing this page.`;
        return;
    }
    state.saving = true;
    try {
        const res = await apiJson<{ revision_version: number; document_revision?: number }>(
            state.bootstrap.urls.publish,
            'POST',
            {
                ...state.bootstrap.page,
                document: state.document,
                document_revision: state.documentRevision,
                lock_token: state.lockToken,
            },
        );
        if (Number.isInteger(res.document_revision)) {
            state.documentRevision = res.document_revision as number;
        }
        state.bootstrap.page.status = 'published';
        state.dirty = false;
        clearLocalRecovery();
        state.conflict = false;
        state.conflictRevision = null;
        state.healthDrawerOpen = false;
        state.statusMessage = `Published v${res.revision_version}`;
    } catch (error) {
        handleMutationError(error);
    } finally {
        state.saving = false;
    }
}

function onWidgetDragStart(event: DragEvent, type: string): void {
    draggingType.value = type;
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'copy';
        event.dataTransfer.setData('text/plain', type);
    }
}

function handleCanvasDrop(event: DragEvent): void {
    const type = draggingType.value || event.dataTransfer?.getData('text/plain')?.trim() || '';
    if (!type) return;
    const widget = state.bootstrap?.widgets.find((item) => item.type === type);
    if (widget && isWidgetLocked(widget)) {
        licenseNotice.value = `${widget.label} requires the ${widget.requires_product} license. Activate it to add this Pro widget.`;
        draggingType.value = null;
        return;
    }
    let position = state.document.blocks.length;
    let targetParentId: string | null = null;
    let targetSlotIndex = 0;

    const iframe = canvasFrame.value;
    if (iframe?.contentDocument) {
        const rect = iframe.getBoundingClientRect();
        const x = (event.clientX - rect.left) / scaleFactor.value;
        const y = (event.clientY - rect.top) / scaleFactor.value;
        const hit = iframe.contentDocument.elementFromPoint(x, y);
        const slotEl = hit?.closest('[data-cms-column-slot]');
        if (slotEl) {
            const rawSlot = slotEl.getAttribute('data-cms-column-slot') || '';
            const sep = rawSlot.lastIndexOf(':');
            if (sep > 0) {
                targetParentId = rawSlot.slice(0, sep);
                targetSlotIndex = Number(rawSlot.slice(sep + 1)) || 0;
            }
        } else {
            const blockEl = hit?.closest('[data-cms-block-id]');
            if (blockEl) {
                position = Number(blockEl.getAttribute('data-cms-block-index')) + 1;
            }
        }
    }

    if (targetParentId) {
        store.addBlock(type, undefined, targetParentId, targetSlotIndex);
    } else {
        store.addBlock(type, position);
    }
    openInspector('block');
    draggingType.value = null;
}

function onMessage(event: MessageEvent): void {
    if (
        !isTrustedCanvasMessage(
            event.data,
            event,
            window.location.origin,
            canvasFrame.value?.contentWindow ?? null,
        )
    ) {
        return;
    }

    const msg: CanvasBridgeMessage = event.data;

    if (msg.type === 'ready') {
        if (!initialSyncDispatched) {
            initialSyncDispatched = true;
            isHydrating = false;
            void syncCanvas(true);
        }
    } else if (msg.type === 'force-sync') {
        void syncCanvas(true);
    } else if (msg.type === 'protocol-error') {
        state.statusMessage = 'Canvas protocol error: ' + String(msg.payload.message ?? 'unsupported protocol');
    } else if (msg.type === 'error') {
        state.statusMessage = 'Canvas error: ' + (msg.error?.message ?? 'unknown error');
    } else if (msg.type === 'select-block' && typeof msg.payload.blockId === 'string') {
        state.selectedId = msg.payload.blockId;
        openInspector('block');
    } else if (msg.type === 'clear-selection') {
        state.inspectorOpen = false;
        if (state.leftTab === 'inspector') state.leftTab = 'widgets';
    } else if (msg.type === 'update-field' && typeof msg.payload.blockId === 'string') {
        store.updateField(msg.payload.blockId, String(msg.payload.field ?? ''), msg.payload.value ?? '');
    } else if (msg.type === 'delete-block' && typeof msg.payload.blockId === 'string') {
        store.deleteBlock(msg.payload.blockId);
    } else if (msg.type === 'duplicate-block' && typeof msg.payload.blockId === 'string') {
        store.duplicateBlock(msg.payload.blockId);
    } else if (msg.type === 'toggle-hide-block' && typeof msg.payload.blockId === 'string') {
        store.toggleHidden(msg.payload.blockId);
    } else if (msg.type === 'resize-block' && typeof msg.payload.blockId === 'string') {
        const updates: Record<string, string> = {};
        if (typeof msg.payload.width === 'string' && msg.payload.width !== '') {
            updates.width = msg.payload.width;
        }
        if (typeof msg.payload.height === 'string' && msg.payload.height !== '') {
            updates.height = msg.payload.height;
        }
        if (Object.keys(updates).length > 0) {
            store.updateStylesBatch(msg.payload.blockId, updates);
        }
    } else if (msg.type === 'update-styles-batch' && typeof msg.payload.blockId === 'string' && msg.payload.styles && typeof msg.payload.styles === 'object') {
        const allowed = new Set([
            'width', 'height', 'max_width', 'z_index',
            'position', 'top', 'right', 'bottom', 'left',
            'transform', 'transform_origin',
            'padding_top', 'padding_right', 'padding_bottom', 'padding_left',
            'margin_top', 'margin_right', 'margin_bottom', 'margin_left',
            'flex_direction', 'flex_wrap', 'justify_content', 'align_items', 'gap',
            'grid_columns', 'grid_rows', 'grid_column', 'grid_row',
        ]);
        const filtered: Record<string, string> = {};
        for (const [k, v] of Object.entries(msg.payload.styles as Record<string, unknown>)) {
            if (allowed.has(k) && typeof v === 'string' && (v.trim() !== '' || k === 'transform' || k === 'transform_origin')) {
                filtered[k] = v.trim();
            }
        }
        if (Object.keys(filtered).length > 0) {
            store.updateStylesBatch(msg.payload.blockId, filtered);
        }
    } else if (msg.type === 'z-index-action' && typeof msg.payload.blockId === 'string') {
        const act = String(msg.payload.action ?? '');
        if (act === 'forward' || act === 'backward' || act === 'front' || act === 'back') {
            store.adjustZIndex(msg.payload.blockId, act);
        }
    } else if (msg.type === 'layer-order' && typeof msg.payload.blockId === 'string') {
        const act = String(msg.payload.action ?? '');
        if (act === 'front') store.bringToFront(msg.payload.blockId);
        else if (act === 'forward') store.bringForward(msg.payload.blockId);
        else if (act === 'backward') store.sendBackward(msg.payload.blockId);
        else if (act === 'back') store.sendToBack(msg.payload.blockId);
    } else if (msg.type === 'marquee-select' && Array.isArray(msg.payload.ids)) {
        const ids = (msg.payload.ids as unknown[]).filter((x): x is string => typeof x === 'string');
        const mode = String(msg.payload.mode ?? 'replace');
        if (mode === 'add') {
            store.setMultiSelection([...state.selectedIds, ...ids]);
        } else if (mode === 'toggle') {
            const set = new Set(state.selectedIds);
            for (const id of ids) {
                if (set.has(id)) set.delete(id);
                else set.add(id);
            }
            store.setMultiSelection(Array.from(set));
        } else {
            store.setMultiSelection(ids);
        }
    } else if (msg.type === 'move-blocks-delta' && Array.isArray(msg.payload.ids)) {
        const ids = (msg.payload.ids as unknown[]).filter((x): x is string => typeof x === 'string');
        const dx = Number(msg.payload.deltaX ?? 0);
        const dy = Number(msg.payload.deltaY ?? 0);
        if (Number.isFinite(dx) && Number.isFinite(dy)) {
            store.moveBlocksDelta(ids, dx, dy);
        }
    } else if (msg.type === 'rotate-blocks-group' && Array.isArray(msg.payload.ids)) {
        const ids = (msg.payload.ids as unknown[]).filter((x): x is string => typeof x === 'string');
        const angle = Number(msg.payload.angle ?? 0);
        const center = msg.payload.center && typeof msg.payload.center === 'object'
            ? { x: Number((msg.payload.center as any).x ?? 0), y: Number((msg.payload.center as any).y ?? 0) }
            : null;
        const rects = Array.isArray(msg.payload.rects) ? msg.payload.rects : undefined;
        if (ids.length > 0 && Number.isFinite(angle) && angle !== 0) {
            if (center) {
                store.rotateBlocksAroundCenter(ids, angle, center, rects);
            } else {
                store.rotateBlocks(ids, angle);
            }
        }
    } else if (msg.type === 'convert-layout' && typeof msg.payload.blockId === 'string') {
        const mode = String(msg.payload.mode ?? '');
        if (mode === 'block' || mode === 'flex-row' || mode === 'flex-col' || mode === 'grid-2' || mode === 'grid-3') {
            store.convertLayout(msg.payload.blockId, mode);
        }
    } else if (
        msg.type === 'resize-columns' &&
        typeof msg.payload.leftId === 'string' &&
        typeof msg.payload.rightId === 'string' &&
        typeof msg.payload.leftPct === 'number' &&
        typeof msg.payload.rightPct === 'number'
    ) {
        store.resizeAdjacentColumns(
            msg.payload.leftId,
            msg.payload.rightId,
            msg.payload.leftPct,
            msg.payload.rightPct,
        );
    } else if (msg.type === 'reorder-block' && typeof msg.payload.blockId === 'string') {
        store.moveBlock(msg.payload.blockId, Number(msg.payload.position ?? 0));
        previewOrderOnCanvas();
    } else if (msg.type === 'drop-block' && typeof msg.payload.draggedId === 'string' && typeof msg.payload.targetId === 'string') {
        const rawPos = String(msg.payload.position ?? 'before');
        if (rawPos === 'grid-cell' && typeof msg.payload.col === 'number' && typeof msg.payload.row === 'number') {
            store.dropBlockInGridCell(msg.payload.draggedId, msg.payload.targetId, msg.payload.col, msg.payload.row);
        } else {
            const pos = rawPos === 'after' || rawPos === 'inside' || rawPos === 'left' || rawPos === 'right' ? rawPos : 'before';
            if (msg.payload.duplicate === true) {
                store.duplicateBlock(msg.payload.draggedId);
                const dup = store.selectedBlock();
                if (dup) {
                    store.dropBlockWithTransform(dup.id, msg.payload.targetId, pos);
                }
            } else {
                store.dropBlockWithTransform(msg.payload.draggedId, msg.payload.targetId, pos);
            }
        }
    } else if (msg.type === 'replace-block' && typeof msg.payload.blockId === 'string') {
        const targetId = msg.payload.blockId;
        const current = findBlockById(state.document.blocks, targetId);
        if (current && !state.readOnly) {
            replaceSearch.value = '';
            replaceModal.value = { blockId: targetId, currentType: current.type };
        }
    } else if (msg.type === 'add-layout' && typeof msg.payload.type === 'string') {
        if (!state.readOnly) {
            store.addBlock(msg.payload.type);
            const added = store.selectedBlock();
            if (added) {
                if (msg.payload.data && typeof msg.payload.data === 'object') {
                    Object.entries(msg.payload.data as Record<string, unknown>).forEach(([k, v]) => {
                        store.updateField(added.id, k, v);
                    });
                }

                const makeSlot = (width?: string) => ({
                    id: typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function'
                        ? crypto.randomUUID()
                        : 'blk-' + Math.random().toString(36).slice(2, 10),
                    type: 'div_block',
                    data: { tag: 'div', blocks: [] },
                    style: width ? { base: { normal: { width } } } : {},
                });

                const structure = String(msg.payload.structure ?? '');
                let childBlocks: Record<string, unknown>[] = [];

                if (structure === 'flex-col' || structure === 'flex-row') {
                    childBlocks = [makeSlot('100%')];
                } else if (structure === 'flex-50-50') {
                    childBlocks = [makeSlot('48%'), makeSlot('48%')];
                } else if (structure === 'flex-33-66') {
                    childBlocks = [makeSlot('32%'), makeSlot('65%')];
                } else if (structure === 'flex-4-col') {
                    childBlocks = [
                        makeSlot('23%'),
                        makeSlot('23%'),
                        makeSlot('23%'),
                        makeSlot('23%'),
                    ];
                } else if (structure === 'flex-25-50-25') {
                    childBlocks = [
                        makeSlot('23%'),
                        makeSlot('48%'),
                        makeSlot('23%'),
                    ];
                } else if (structure === 'flex-2x2') {
                    childBlocks = [
                        makeSlot('48%'),
                        makeSlot('48%'),
                        makeSlot('48%'),
                        makeSlot('48%'),
                    ];
                } else if (structure === 'flex-2-1') {
                    childBlocks = [
                        makeSlot('48%'),
                        makeSlot('48%'),
                        makeSlot('100%'),
                    ];
                } else if (structure === 'flex-1-2') {
                    childBlocks = [
                        makeSlot('48%'),
                        {
                            id: typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function'
                                ? crypto.randomUUID()
                                : 'blk-' + Math.random().toString(36).slice(2, 10),
                            type: 'flexbox',
                            data: {
                                direction: 'column',
                                wrap: 'nowrap',
                                justify: 'flex-start',
                                align: 'stretch',
                                gap: '1rem',
                                blocks: [makeSlot('100%'), makeSlot('100%')],
                            },
                            style: { base: { normal: { width: '48%' } } },
                        },
                    ];
                } else if (structure === 'flex-3x2') {
                    childBlocks = Array.from({ length: 6 }, () => makeSlot('31%'));
                } else if (typeof msg.payload.slots === 'number' && msg.payload.slots > 0) {
                    childBlocks = Array.from({ length: msg.payload.slots }, () => makeSlot());
                }

                if (childBlocks.length > 0) {
                    store.updateField(added.id, 'blocks', childBlocks);
                }
            }
            rightPaneMode.value = 'block';
            state.inspectorOpen = true;
        }
    } else if (msg.type === 'open-add') {
        if (msg.payload.tab === 'library') {
            libraryModalOpen.value = true;
        } else {
            state.leftDrawerOpen = true;
            state.leftTab = 'widgets';
        }
    } else if (msg.type === 'shortcut') {
        const act = msg.payload.action;
        if (act === 'save') void saveDraft();
        else if (act === 'undo') store.undo();
        else if (act === 'redo') store.redo();
        else if (act === 'focus-mode') {
            const showPanels = !(state.leftDrawerOpen || state.inspectorOpen);
            state.leftDrawerOpen = showPanels;
            state.inspectorOpen = showPanels;
        }
    }
}

watch(sidebarRef, (el) => {
    sidebarObserver?.disconnect();
    sidebarHeight.value = el ? el.offsetHeight : null;
    if (!el) return;
    sidebarObserver = new ResizeObserver(() => {
        sidebarHeight.value = el.offsetHeight;
    });
    sidebarObserver.observe(el);
});

function handleGlobalKeyDown(event: KeyboardEvent): void {
    // Phase 3 Accessibility: Escape closes the topmost open builder modal
    if (event.key === 'Escape') {
        if (styleLibraryModalOpen.value) {
            event.preventDefault();
            styleLibraryModalOpen.value = false;
            return;
        }
        if (diagnosticsModalOpen.value) {
            event.preventDefault();
            diagnosticsModalOpen.value = false;
            return;
        }
        if (designSystemModalOpen.value) {
            event.preventDefault();
            designSystemModalOpen.value = false;
            return;
        }
    }

    const target = event.target as HTMLElement | null;
    if (
        target &&
        (target.tagName === 'INPUT' ||
            target.tagName === 'TEXTAREA' ||
            target.tagName === 'SELECT' ||
            target.isContentEditable)
    ) {
        if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 's') {
            event.preventDefault();
            void saveDraft();
        }
        return;
    }

    const mod = event.metaKey || event.ctrlKey;
    const key = event.key.toLowerCase();

    if (mod && key === 's') {
        event.preventDefault();
        void saveDraft();
    } else if (mod && key === 'z' && !event.shiftKey) {
        event.preventDefault();
        store.undo();
    } else if ((mod && key === 'z' && event.shiftKey) || (mod && key === 'y')) {
        event.preventDefault();
        store.redo();
    } else if (mod && event.shiftKey && key === 'l') {
        const ids = state.selectedIds.length > 0 ? state.selectedIds : (state.selectedId ? [state.selectedId] : []);
        if (ids.length > 0) {
            event.preventDefault();
            store.toggleLockBlocks(ids, false);
        }
    } else if (mod && !event.shiftKey && key === 'g' && state.selectedIds.length >= 2) {
        event.preventDefault();
        store.groupBlocks(state.selectedIds);
    } else if (mod && event.shiftKey && key === 'g' && state.selectedId) {
        event.preventDefault();
        store.ungroupBlock(state.selectedId);
    } else if (mod && key === 'd') {
        const ids = state.selectedIds.length > 0 ? state.selectedIds : (state.selectedId ? [state.selectedId] : []);
        if (ids.length > 0) {
            event.preventDefault();
            store.duplicateBlocksWithOffset(ids, event.shiftKey ? { x: 20, y: 20 } : undefined);
        }
    } else if (mod && event.shiftKey && key === 'v') {
        const ids = state.selectedIds.length > 0 ? state.selectedIds : (state.selectedId ? [state.selectedId] : []);
        if (ids.length > 0) {
            event.preventDefault();
            store.pasteStyleMode(ids, 'all');
        }
    } else if (mod && event.altKey && key === 'v') {
        event.preventDefault();
        store.pasteBlocks('structure', state.selectedId);
    } else if (mod && key === 'd') {
        const ids = state.selectedIds.length > 0 ? state.selectedIds : (state.selectedId ? [state.selectedId] : []);
        if (ids.length > 0) {
            event.preventDefault();
            store.duplicateBlocksWithOffset(ids, event.shiftKey ? { x: 20, y: 20 } : undefined);
        }
    } else if (mod && event.shiftKey && key === 'v') {
        const ids = state.selectedIds.length > 0 ? state.selectedIds : (state.selectedId ? [state.selectedId] : []);
        if (ids.length > 0) {
            event.preventDefault();
            store.pasteStyleMode(ids, 'all');
        }
    } else if (mod && event.altKey && key === 'v') {
        event.preventDefault();
        store.pasteBlocks('structure', state.selectedId);
    } else if (mod && key === 'c' && state.selectedId) {
        event.preventDefault();
        if (store.copyBlock(state.selectedId)) {
            state.statusMessage = 'Block copied';
        }
    } else if (mod && key === 'v' && state.clipboardBlock) {
        event.preventDefault();
        if (store.pasteBlock(state.selectedId)) {
            state.statusMessage = 'Block pasted';
        }
    } else if (mod && key === 'd' && state.selectedId) {
        event.preventDefault();
        store.duplicateBlock(state.selectedId);
    } else if ((key === 'delete' || key === 'backspace') && state.selectedId && !state.readOnly) {
        event.preventDefault();
        store.deleteBlock(state.selectedId);
    } else if (key === 'escape') {
        confirmDialog.value = null;
        libraryModalOpen.value = false;
        saveMenuOpen.value = false;
        state.healthDrawerOpen = false;
    }
}

function releaseLockKeepalive(): void {
    if (!state.lockToken || !state.bootstrap) return;
    const token = state.lockToken;
    state.lockToken = null;
    void fetch(state.bootstrap.urls.lock_release, {
        method: 'POST',
        credentials: 'same-origin',
        keepalive: true,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': props.csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({ lock_token: token }),
    });
}

onMounted(async () => {
    window.addEventListener('message', onMessage);
    window.addEventListener('beforeunload', handleBeforeUnload);
    window.addEventListener('pagehide', releaseLockKeepalive);
    window.addEventListener('keydown', handleGlobalKeyDown);
    const data = props.initialBootstrap ?? (await apiJson<BuilderBootstrap>(props.bootstrapUrl));
    store.init(data);
    checkLocalRecovery();
    if (data.lock?.ttl_seconds && data.urls?.lock_heartbeat) {
        lockTimer = window.setInterval(() => void heartbeatLock(), Math.max(30, data.lock.ttl_seconds / 3) * 1000);
    }
    if (data.urls?.draft) {
        autosaveTimer = window.setInterval(() => {
            if (state.dirty && !state.saving && !state.readOnly && !state.conflict) {
                void saveDraft();
            }
        }, 30_000);
    }
});

onUnmounted(() => {
    window.removeEventListener('message', onMessage);
    window.removeEventListener('beforeunload', handleBeforeUnload);
    window.removeEventListener('pagehide', releaseLockKeepalive);
    window.removeEventListener('keydown', handleGlobalKeyDown);
    if (autosaveTimer !== null) {
        window.clearInterval(autosaveTimer);
        autosaveTimer = null;
    }
    resizeObserver?.disconnect();
    sidebarObserver?.disconnect();
    if (lockTimer !== null) {
        window.clearInterval(lockTimer);
        lockTimer = null;
    }
    if (state.lockToken && state.bootstrap) {
        void fetch(state.bootstrap.urls.lock_release, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': props.csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ lock_token: state.lockToken }),
        });
    }
});
</script>

<template>
    <div v-if="state.loaded && state.bootstrap" style="display: flex; flex-direction: column; gap: 1rem;">
        <BuilderTopBar
            :pages-index-url="state.bootstrap.urls.pages_index"
            :page-title="state.bootstrap.page.title"
            :viewport="state.viewport"
            :dirty="state.dirty"
            :status-message="state.statusMessage"
            :can-undo="canUndo"
            :can-redo="canRedo"
            :has-selected-block="Boolean(selectedBlock)"
            :read-only="state.readOnly"
            :revisions-count="state.bootstrap.revisions.length"
            :mode="state.mode"
            :saving="state.saving"
            :can-publish="state.bootstrap.permissions.canPublish"
            :save-menu-open="saveMenuOpen"
            :save-menu-pos="saveMenuPos"
            @update:viewport="state.viewport = $event"
            @undo="store.undo()"
            @redo="store.redo()"
            @save-template="saveSelectedAsTemplate()"
            @open-history="openInspector('page')"
            @open-templates="libraryModalOpen = true"
            @open-design-system="openDesignSystemModal"
            @open-diagnostics="diagnosticsModalOpen = true"
            @toggle-mode="state.mode = state.mode === 'edit' ? 'preview' : 'edit'"
            @toggle-save-menu="toggleSaveMenu($event)"
            @close-save-menu="saveMenuOpen = false"
            @save-draft="saveDraft()"
            @open-publish="openPublishChecklist()"
        />

        <div v-if="recoverySnapshot" role="status" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-indigo-300 bg-indigo-50 px-4 py-2 text-xs text-indigo-900 dark:border-indigo-700 dark:bg-indigo-950 dark:text-indigo-200">
            <span>An unsaved local draft from this browser is available.</span>
            <div class="flex items-center gap-2">
                <button type="button" @click="restoreLocalRecovery()" class="rounded-lg bg-primary-600 px-3 py-1 font-semibold text-white hover:bg-primary-500">Restore</button>
                <button type="button" @click="clearLocalRecovery()" class="rounded-lg border border-indigo-300 px-3 py-1 font-semibold dark:border-indigo-700">Discard</button>
            </div>
        </div>

        <div v-if="state.conflict" role="alert" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-red-300 bg-red-50 px-4 py-2.5 text-sm text-red-900 dark:border-red-700 dark:bg-red-950 dark:text-red-200">
            <div>
                <p class="font-semibold">Draft changed elsewhere.</p>
                <p class="text-xs">
                    <template v-if="state.conflictRevision !== null">
                        The server is at v{{ state.conflictRevision }}.
                    </template>
                    Reloading discards your local unsaved changes.
                </p>
            </div>
            <button
                type="button"
                @click="reloadLatestDraft()"
                :disabled="state.loadingLatest || state.saving"
                class="rounded-lg border border-red-300 bg-white px-3 py-1.5 text-xs font-semibold text-red-800 shadow-sm disabled:opacity-50 dark:border-red-700 dark:bg-red-900 dark:text-red-100"
            >
                {{ state.loadingLatest ? 'Reloading...' : 'Reload latest draft' }}
            </button>
        </div>

        <div v-if="state.readOnly" class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200">
            Read only â€” {{ state.lockOwnerName || 'another editor' }} is editing this page. The editor will try to acquire the lock automatically.
        </div>

        <!-- Each side panel can be closed independently to widen the canvas. -->
        <div :style="{ display: 'grid', gridTemplateColumns: workspaceColumns, gap: '0.75rem', alignItems: 'stretch', height: 'calc(100vh - 155px)', minHeight: '680px' }">
            <!-- Left Sidebar Card -->
            <aside v-if="state.leftDrawerOpen" ref="sidebarRef" class="rounded-2xl border border-gray-200/90 bg-white shadow-sm dark:border-gray-700/90 dark:bg-gray-900" style="padding: 0.85rem; height: 100%; display: flex; flex-direction: column; overflow-y: auto;">
                <div class="mb-3 flex flex-col gap-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            {{ state.leftTab === 'widgets' ? 'Widgets' : state.leftTab === 'outline' ? `Outline (${state.document.blocks.length})` : state.leftTab === 'components' ? `Components (${reusableComponents.length})` : 'Inspector' }}
                        </span>
                    </div>
                    <div class="grid grid-cols-4 gap-0.5 rounded-lg bg-gray-100 p-0.5 dark:bg-gray-800" data-left-sidebar-tabs="true">
                        <button type="button" data-left-tab="widgets" @click="state.leftTab = 'widgets'; state.inspectorOpen = false" :class="state.leftTab === 'widgets' ? 'bg-white text-primary-600 shadow-sm dark:bg-gray-900 dark:text-primary-400' : 'text-gray-600 hover:text-gray-900 dark:text-gray-300'" class="rounded-md px-1 py-1 text-[10px] font-semibold transition">Widgets</button>
                        <button type="button" data-left-tab="outline" @click="state.leftTab = 'outline'; state.inspectorOpen = false" :class="state.leftTab === 'outline' ? 'bg-white text-primary-600 shadow-sm dark:bg-gray-900 dark:text-primary-400' : 'text-gray-600 hover:text-gray-900 dark:text-gray-300'" class="rounded-md px-1 py-1 text-[10px] font-semibold transition">Outline</button>
                        <button type="button" data-left-tab="components" @click="openComponentsTab" :class="state.leftTab === 'components' ? 'bg-white text-primary-600 shadow-sm dark:bg-gray-900 dark:text-primary-400' : 'text-gray-600 hover:text-gray-900 dark:text-gray-300'" class="rounded-md px-1 py-1 text-[10px] font-semibold transition">Comps</button>
                        <button type="button" data-left-tab="inspector" @click="openInspector(rightPaneMode)" :class="state.leftTab === 'inspector' ? 'bg-white text-primary-600 shadow-sm dark:bg-gray-900 dark:text-primary-400' : 'text-gray-600 hover:text-gray-900 dark:text-gray-300'" class="rounded-md px-1 py-1 text-[10px] font-semibold transition">Inspect</button>
                    </div>
                </div>

                <WidgetLibrary
                    v-if="state.leftTab === 'widgets'"
                    :widgets="filteredWidgets"
                    :categories="categories"
                    :selected-category="selectedCategory"
                    :search="widgetSearch"
                    :read-only="state.readOnly"
                    :has-locked-pro-widgets="hasLockedProWidgets"
                    :license-notice="licenseNotice"
                    :licenses-url="state.bootstrap.urls.licenses"
                    :is-widget-locked="isWidgetLocked"
                    @update:search="widgetSearch = $event"
                    @update:selected-category="selectedCategory = $event"
                    @add="addWidget"
                    @drag-start="onWidgetDragStart"
                    @drag-end="draggingType = null"
                />

                <div v-else-if="state.leftTab === 'outline'" style="max-height: 64vh; overflow-y: auto;">
                    <OutlineTree
                        :blocks="state.document.blocks"
                        :selected-id="state.selectedId"
                        :selected-ids="state.selectedIds"
                        :read-only="state.readOnly"
                        :drag-id="outlineDragId"
                        :drag-over-id="outlineDragOverId"
                        :drag-over-mode="outlineDragOverMode"
                        @select="(id, ev) => { if (ev?.shiftKey) { store.selectRange(id, state.document.blocks.map((b) => b.id)); } else { store.toggleSelectBlock(id, Boolean(ev?.ctrlKey || ev?.metaKey)); } }"
                        @duplicate="(id) => store.duplicateBlock(id)"
                        @replace="(id) => { const b = findBlockById(state.document.blocks, id); if (b && !state.readOnly) { replaceSearch = ''; replaceModal = { blockId: id, currentType: b.type }; } }"
                        @rename="(id, label) => store.updateField(id, '_label', label)"
                        @delete="(id) => store.deleteBlock(id)"
                        @toggle-hidden="(id) => store.toggleHidden(id)"
                        @toggle-lock="(id, recursive) => store.toggleLockBlocks([id], Boolean(recursive))"
                        @batch-lock="(ids) => store.lockBlocks(ids, true)"
                        @batch-unlock="(ids) => store.unlockBlocks(ids, true)"
                        @group="(ids) => store.groupBlocks(ids)"
                        @ungroup="(id) => store.ungroupBlock(id)"
                        @batch-duplicate="(ids) => store.duplicateBlocks(ids)"
                        @batch-delete="(ids) => store.deleteBlocks(ids)"
                        @batch-align="(ids, align) => store.alignBlocks(ids, align)"
                        @batch-distribute="handleBatchDistribute"
                        @clear-selection="store.clearMultiSelection()"
                        @drag-start="onOutlineDragStart"
                        @drag-over="onOutlineDragOver"
                        @drop="onOutlineDrop"
                        @drop-root="onOutlineDropRoot"
                        @drag-end="onOutlineDragEnd"
                    />
                </div>
                <ComponentLibraryPanel
                    v-else-if="state.leftTab === 'components'"
                    :components="reusableComponents"
                    :loading="componentsLoading"
                    :read-only="state.readOnly"
                    @insert="insertReusableComponent"
                    @delete="deleteReusableComponent"
                    @refresh="loadReusableComponents"
                />
                <div v-else-if="state.leftTab === 'inspector'">
                <div class="mb-2.5 grid grid-cols-2 gap-1 rounded-lg bg-gray-100 p-0.5 dark:bg-gray-800" data-inspector-scope-tabs="true">
                    <button
                        type="button"
                        @click="rightPaneMode = 'page'"
                        :class="rightPaneMode === 'page' ? 'bg-white text-primary-600 shadow-sm dark:bg-gray-900 dark:text-primary-400' : 'text-gray-600 hover:text-gray-900 dark:text-gray-300'"
                        class="rounded-md px-2 py-1 text-[10px] font-semibold transition"
                    >
                        Page Settings
                    </button>
                    <button
                        type="button"
                        @click="rightPaneMode = 'block'"
                        :class="rightPaneMode === 'block' ? 'bg-white text-primary-600 shadow-sm dark:bg-gray-900 dark:text-primary-400' : 'text-gray-600 hover:text-gray-900 dark:text-gray-300'"
                        class="rounded-md px-2 py-1 text-[10px] font-semibold transition"
                    >
                        Selected Block
                    </button>
                </div>

                <PageSettingsPanel
                    v-if="rightPaneMode === 'page'"
                    :page="state.bootstrap.page"
                    :revisions="state.bootstrap.revisions"
                    @dirty="state.dirty = true"
                    @restore="restoreRevision"
                />

                <BlockInspector
                    v-else-if="selectedBlock && selectedWidget && !state.readOnly"
                    :block="selectedBlock"
                    :widget="selectedWidget"
                    :active-tab="state.inspectorTab"
                    :breakpoint="store.activeBreakpoint()"
                    :style-state="state.styleState"
                    :brand-swatches="state.bootstrap.brand_swatches"
                    :can-manage-custom-code="state.bootstrap.permissions.canManageCustomCode"
                    :canvas-frame="canvasFrame"
                    :can-lock="state.bootstrap.permissions.canLock"
                    :media-upload-url="state.bootstrap.urls.media"
                    :csrf-token="csrfToken"
                    :all-blocks="state.document.blocks"
                    @update:active-tab="state.inspectorTab = $event"
                    @select-block="(id) => { state.selectedId = id; }"
                    @update:style-state="state.styleState = $event"
                    @update-field="(f, v) => store.updateField(selectedBlock!.id, f, v)"
                    @update-style="(p, v) => store.updateStyle(selectedBlock!.id, p, v)"
                    @update-styles-batch="(entries) => store.updateStylesBatch(selectedBlock!.id, entries)"
                    @apply-column-proportions="(ratios) => store.applyColumnProportions(selectedBlock!.id, ratios)"
                    @reset-breakpoint="store.resetBreakpointStyles(selectedBlock!.id)"
                    @copy-breakpoint="(fromBp) => store.copyBreakpointStyles(selectedBlock!.id, fromBp)"
                    @replace="replaceSearch = ''; replaceModal = { blockId: selectedBlock!.id, currentType: selectedBlock!.type }"
                    @save-as-component="openSaveComponentModal(selectedBlock!.id)"
                    @update-anchor="(v) => { selectedBlock!.anchor = v; store.pushHistory(); }"
                    @update-interaction="(k, v) => { selectedBlock!.data.interactions = { ...((selectedBlock!.data.interactions as any) ?? {}), [k]: v }; store.pushHistory(); }"
                    @toggle-lock="(k) => { selectedBlock!.locks = { ...(selectedBlock!.locks ?? {}), [k]: !selectedBlock!.locks?.[k] }; store.pushHistory(); }"
                    @attach-class="(slug) => { selectedBlock!.global_classes = Array.from(new Set([...(selectedBlock!.global_classes ?? []), slug])); store.pushHistory(); }"
                    @detach-class="(slug) => { selectedBlock!.global_classes = (selectedBlock!.global_classes ?? []).filter((s) => s !== slug); store.pushHistory(); }"
                    @detach-instance="store.detachInstance(selectedBlock!.id)"
                    @open-design-system="openDesignSystemModal"
                    @open-diagnostics="diagnosticsModalOpen = true"
                    @open-style-library="styleLibraryModalOpen = true"
                    @apply-raw-json="(d) => { selectedBlock!.data = d; store.pushHistory(); }"
                    @copy-block="store.copyBlock(selectedBlock.id) && (state.statusMessage = 'Block copied')"
                    @paste-block="store.pasteBlock(selectedBlock.id) && (state.statusMessage = 'Block pasted')"
                    @copy-style="store.copyStyle(selectedBlock.id) && (state.statusMessage = 'Style copied')"
                    @paste-style="store.pasteStyle(selectedBlock.id) && (state.statusMessage = 'Style pasted')"
                    @duplicate="store.duplicateBlock(selectedBlock.id)"
                    @delete="store.deleteBlock(selectedBlock.id)"
                />
                <p v-else class="py-6 text-center text-xs text-gray-400">
                    {{ state.readOnly ? 'This page is read only while another editor holds the lock.' : 'Select a block on the canvas to inspect its settings.' }}
                </p>
            
                </div>
            </aside>

            <CanvasViewport
                ref="canvasViewportRef"
                :canvas-url="state.bootstrap.urls.canvas"
                :page-slug="state.bootstrap.page.slug"
                :viewport="state.viewport"
                :target-width="targetWidth"
                :scale-factor="scaleFactor"
                :dragging-type="draggingType"
                :device-preset-id="devicePresetId"
                @iframe-load="onCanvasIframeLoad"
                @canvas-drop="handleCanvasDrop"
                @container-resize="containerWidth = $event"
                @select-device="handleSelectDevice"
            />


        </div>

        <!-- Accessible Confirmation Modal -->
        <div
            v-if="confirmDialog"
            ref="confirmDialogRef"
            role="dialog"
            aria-modal="true"
            :aria-label="confirmDialog.title"
            tabindex="-1"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="confirmDialog = null"
            @keydown="trapFocusKeydown($event, confirmDialogRef)"
        >
            <div class="w-full max-w-md space-y-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-xl dark:border-gray-700 dark:bg-gray-900">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">{{ confirmDialog.title }}</h3>
                <p class="text-xs text-gray-600 dark:text-gray-300">{{ confirmDialog.message }}</p>
                <input
                    v-if="typeof confirmDialog.inputValue === 'string'"
                    v-model="confirmDialog.inputValue"
                    :placeholder="confirmDialog.inputPlaceholder ?? ''"
                    @keydown.enter.prevent="runConfirmedAction()"
                    @keydown.escape.prevent="confirmDialog = null"
                    type="text"
                    class="w-full rounded-lg border border-gray-300 px-3 py-1.5 text-xs dark:border-gray-700 dark:bg-gray-800"
                />
                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="confirmDialog = null"
                        class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="runConfirmedAction()"
                        class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-500"
                    >
                        {{ confirmDialog.confirmLabel }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Replace Widget Modal -->
        <div
            v-if="replaceModal"
            role="dialog"
            aria-modal="true"
            aria-label="Replace Widget"
            tabindex="-1"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="replaceModal = null"
            @keydown.escape.prevent="replaceModal = null"
        >
            <div class="w-full max-w-md space-y-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-xl dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Replace Widget ({{ replaceModal.currentType }})</h3>
                    <button type="button" @click="replaceModal = null" class="text-xs text-gray-400 hover:text-gray-600">&times;</button>
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">
                    Preserves block ID, responsive styles, classes, and shared content fields.
                </p>
                <input
                    v-model="replaceSearch"
                    type="search"
                    placeholder="Search widgets..."
                    class="w-full rounded-lg border border-gray-300 px-3 py-1.5 text-xs dark:border-gray-700 dark:bg-gray-800"
                />
                <div class="max-h-64 space-y-1 overflow-y-auto pr-1">
                    <button
                        v-for="w in filteredReplaceWidgets"
                        :key="w.type"
                        type="button"
                        :data-replace-type="w.type"
                        @click="confirmReplaceWidget(w.type)"
                        class="flex w-full items-center justify-between rounded-lg border border-gray-200 px-2.5 py-2 text-left text-xs hover:border-indigo-400 hover:bg-indigo-50/50 dark:border-gray-700 dark:hover:bg-indigo-950/30"
                    >
                        <span class="min-w-0">
                            <span class="block font-semibold text-gray-800 dark:text-gray-100">{{ w.label }}</span>
                            <span class="block text-[10px] text-gray-400">{{ w.type }} &middot; {{ w.category }}</span>
                        </span>
                        <span
                            class="shrink-0 rounded px-1.5 py-0.5 text-[9px] font-semibold"
                            :class="isReplaceCompatible(w.type)
                                ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'
                                : 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300'"
                        >
                            {{ isReplaceCompatible(w.type) ? 'Compatible' : 'New fields' }}
                        </span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Save as Component Modal -->
        <div
            v-if="saveComponentModal"
            role="dialog"
            aria-modal="true"
            aria-label="Save as Component"
            tabindex="-1"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="saveComponentModal = null"
            @keydown.escape.prevent="saveComponentModal = null"
        >
            <div class="w-full max-w-md space-y-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-xl dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Save as Reusable Component</h3>
                    <button type="button" @click="saveComponentModal = null" class="text-xs text-gray-400 hover:text-gray-600">&times;</button>
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">
                    Saves a clean snapshot of this <strong>{{ saveComponentModal.blockType }}</strong> block into your Component Library.
                </p>
                <div class="space-y-2">
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-gray-700 dark:text-gray-300">Component Name</label>
                        <input
                            v-model="saveComponentModal.name"
                            type="text"
                            placeholder="e.g. Primary Pricing Section"
                            class="w-full rounded-lg border border-gray-300 px-3 py-1.5 text-xs dark:border-gray-700 dark:bg-gray-800"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-gray-700 dark:text-gray-300">Sync Mode</label>
                        <select
                            v-model="saveComponentModal.syncMode"
                            class="w-full rounded-lg border border-gray-300 px-3 py-1.5 text-xs dark:border-gray-700 dark:bg-gray-800"
                        >
                            <option value="linked">Linked Master (updates sync across pages)</option>
                            <option value="copy">Independent Copy (detached on insert)</option>
                        </select>
                    </div>
                    <p v-if="saveComponentModal.error" class="text-[11px] font-semibold text-red-600">{{ saveComponentModal.error }}</p>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="saveComponentModal = null" class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold dark:border-gray-700">Cancel</button>
                    <button
                        type="button"
                        :disabled="saveComponentModal.saving"
                        @click="submitSaveComponent()"
                        class="rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-500 disabled:opacity-50"
                    >
                        {{ saveComponentModal.saving ? 'Saving...' : 'Save Component' }}
                    </button>
                </div>
            </div>
        </div>

        <TemplateLibraryModal
            :open="libraryModalOpen"
            :templates="state.bootstrap?.templates ?? []"
            :marketplace-url="state.bootstrap?.urls.marketplace ?? ''"
            :marketplace-browser-url="state.bootstrap?.urls.marketplace_browser ?? ''"
            @close="libraryModalOpen = false"
            @insert="insertProTemplate"
        />

        <!-- Health Checklist Modal -->
        <div v-if="state.healthDrawerOpen" style="position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,0.6); display: flex; align-items: center; justify-content: center; padding: 1rem;">
            <div class="w-full max-w-md rounded-xl border border-gray-200 bg-white p-5 shadow-xl dark:border-gray-700 dark:bg-gray-900">
                <h3 class="text-sm font-bold">Pre-Publish Health Check</h3>
                <div class="mt-3 space-y-2 text-xs">
                    <div v-for="(issue, idx) in state.healthIssues" :key="idx" class="rounded border border-amber-300 bg-amber-50 p-2 text-amber-900">
                        {{ issue.message }}
                    </div>
                    <p v-if="state.healthIssues.length === 0" class="text-emerald-600">All SEO &amp; accessibility checks passed!</p>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" @click="state.healthDrawerOpen = false" class="rounded border px-3 py-1 text-xs">Cancel</button>
                    <button type="button" @click="confirmPublish()" style="background: #4f46e5; color: #fff;" class="rounded px-3 py-1 text-xs font-semibold">Publish Now</button>
                </div>
            </div>
        </div>
        <!-- Design Style Presets Library Modal (Phase 11) -->
        <div
            v-if="styleLibraryModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Design Style Presets Library"
            @click.self="styleLibraryModalOpen = false"
        >
            <div class="flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-200 px-5 py-3.5 dark:border-gray-700">
                    <div>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Design Style Presets Library</h2>
                        <p class="text-[11px] text-gray-500">Global, Component &amp; Local Reusable Style Presets</p>
                    </div>
                    <button
                        type="button"
                        @click="styleLibraryModalOpen = false"
                        class="rounded-lg px-2.5 py-1 text-xs font-semibold text-gray-500 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800"
                    >
                        Close
                    </button>
                </div>
                <div class="flex-1 overflow-y-auto p-5">
                    <StyleLibraryModal
                        :selected-block="selectedBlock"
                        :csrf-token="props.csrfToken"
                        @apply-preset="({ preset, preserveLocal }) => {
                            if (selectedBlock) {
                                store.applyStylePreset(selectedBlock.id, preset, preserveLocal);
                                state.statusMessage = `Applied preset: ${preset.name}`;
                                styleLibraryModalOpen = false;
                            }
                        }"
                    />
                </div>
            </div>
        </div>

        <!-- Diagnostics Dashboard Modal (Phase 10) -->
        <div
            v-if="diagnosticsModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Accessibility & Performance Diagnostics"
            @click.self="diagnosticsModalOpen = false"
        >
            <div class="flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-200 px-5 py-3.5 dark:border-gray-700">
                    <div>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Accessibility &amp; Performance Diagnostics</h2>
                        <p class="text-[11px] text-gray-500">WCAG 2.2 AA, Performance, Visual Quality &amp; Responsive Audit</p>
                    </div>
                    <button
                        type="button"
                        @click="diagnosticsModalOpen = false"
                        class="rounded-lg px-2.5 py-1 text-xs font-semibold text-gray-500 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800"
                    >
                        Close
                    </button>
                </div>
                <div class="flex-1 overflow-y-auto p-5">
                    <DiagnosticsDashboard
                        :blocks="state.document.blocks"
                        :breakpoint="store.activeBreakpoint()"
                        :viewport-width="targetWidth"
                        :canvas-frame="canvasFrame"
                        @select-block="(id) => { store.selectBlock(id); diagnosticsModalOpen = false; }"
                        @apply-safe-fix="({ blockId, prop, value }) => { store.updateStyle(blockId, prop, value); }"
                    />
                </div>
            </div>
        </div>

        <!-- Global Design System Manager Modal -->
        <div
            v-if="designSystemModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Global Design System Manager"
            @click.self="designSystemModalOpen = false"
        >
            <div class="flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-200 px-5 py-3.5 dark:border-gray-700">
                    <div>
                        <h3 class="text-sm font-bold text-gray-950 dark:text-white">Global Design System</h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">Manage reusable CSS custom properties across all pages.</p>
                    </div>
                    <button
                        type="button"
                        @click="designSystemModalOpen = false"
                        class="rounded-lg px-2.5 py-1 text-xs font-semibold text-gray-500 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800"
                    >
                        Close
                    </button>
                </div>
                <div class="flex-1 overflow-y-auto p-5">
                    <DesignSystemPanel
                        :tokens="designTokens"
                        @update-tokens="(next) => { designTokens = next; designTokensDirty = true; designTokensMessage = ''; }"
                    />
                </div>
                <div class="flex items-center justify-between gap-3 border-t border-gray-200 px-5 py-3 dark:border-gray-700">
                    <span v-if="designTokensError" class="text-xs text-red-600 dark:text-red-400">{{ designTokensError }}</span>
                    <span v-else-if="designTokensMessage" class="text-xs text-emerald-600 dark:text-emerald-400">{{ designTokensMessage }}</span>
                    <span v-else-if="designTokensDirty" class="text-xs text-amber-600 dark:text-amber-400">Unsaved token changes</span>
                    <span v-else class="text-xs text-gray-400">All tokens synced</span>
                    <button
                        type="button"
                        :disabled="designTokensSaving || !designTokensDirty"
                        @click="saveDesignTokens"
                        class="rounded-lg bg-primary-600 px-4 py-1.5 text-xs font-semibold text-white transition hover:bg-primary-500 disabled:opacity-40"
                    >
                        {{ designTokensSaving ? 'Saving…' : 'Save Design Tokens' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div v-else class="p-8 text-center text-xs text-gray-500">Loading Vue Visual Builder...</div>
</template>

