<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import BlockInspector from './BlockInspector.vue';
import PageSettingsPanel from './PageSettingsPanel.vue';
import TemplateLibraryModal from './TemplateLibraryModal.vue';
import type { ProTemplateDefinition } from './types';
import { createBuilderStore } from './store';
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

const canvasFrame = ref<HTMLIFrameElement | null>(null);
const canvasWrap = ref<HTMLElement | null>(null);
const sidebarRef = ref<HTMLElement | null>(null);
const sidebarHeight = ref<number | null>(null);
const containerWidth = ref(500);
const widgetSearch = ref('');
const selectedCategory = ref('all');
const draggingType = ref<string | null>(null);
const outlineDragId = ref<string | null>(null);
const outlineDragOverId = ref<string | null>(null);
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

function toggleSaveMenu(): void {
    if (saveMenuOpen.value) {
        saveMenuOpen.value = false;
        return;
    }
    const rect = saveMenuButton.value?.getBoundingClientRect();
    if (rect) {
        saveMenuPos.value = {
            top: Math.round(rect.bottom + 6),
            right: Math.round(window.innerWidth - rect.right),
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

function onOutlineDragOver(blockId: string): void {
    if (outlineDragId.value && outlineDragId.value !== blockId) {
        outlineDragOverId.value = blockId;
    }
}

function onOutlineDrop(blockId: string): void {
    const draggedId = outlineDragId.value;
    outlineDragId.value = null;
    outlineDragOverId.value = null;

    if (!draggedId || draggedId === blockId) return;

    const toIndex = state.document.blocks.findIndex((block) => block.id === blockId);
    if (toIndex !== -1) {
        store.moveBlock(draggedId, toIndex);
        previewOrderOnCanvas();
    }
}

function onOutlineDragEnd(): void {
    outlineDragId.value = null;
    outlineDragOverId.value = null;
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

const targetWidth = computed(() => {
    if (state.viewport === 'mobile') return 390;
    if (state.viewport === 'tablet') return 768;
    return Math.max(320, Math.round(containerWidth.value));
});
const scaleFactor = computed(() =>
    state.viewport === 'desktop' ? 1 : Math.min(1, Math.max(320, containerWidth.value) / targetWidth.value),
);
const workspaceColumns = computed(() => {
    const columns: string[] = [];
    if (state.leftDrawerOpen) columns.push(state.leftTab === 'inspector' ? '260px' : '200px');
    columns.push('minmax(0, 1fr)');
    return columns.join(' ');
});

let renderTimer: number | null = null;
let resizeObserver: ResizeObserver | null = null;
let sidebarObserver: ResizeObserver | null = null;
let renderSequence = 0;
let lockTimer: number | null = null;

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

async function syncCanvas(): Promise<void> {
    const frame = canvasFrame.value;
    if (!state.bootstrap || !frame?.contentWindow) return;

    const sequence = ++renderSequence;
    const requestId = String(sequence);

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

function scheduleSync(): void {
    if (renderTimer !== null) window.clearTimeout(renderTimer);
    renderTimer = window.setTimeout(() => void syncCanvas(), 120);
    // Sync blocks back to Filament CreatePage/EditPage Livewire form state
    const lw = (window as any).Livewire;
    if (lw && typeof lw.dispatch === 'function') {
        lw.dispatch('builder-blocks-updated', {
            blocks: JSON.parse(JSON.stringify(state.document.blocks)),
            schemaVersion: state.document.schema_version,
        });
    }
}

watch(() => state.document.blocks, scheduleSync, { deep: true });
watch(() => [state.selectedId, state.mode], () => void syncCanvas());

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

async function heartbeatLock(): Promise<void> {
    if (!state.bootstrap) return;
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
        state.readOnly = false;
        state.bootstrap.lock.acquired = true;
        if (wasReadOnly) {
            state.mode = 'edit';
            state.statusMessage = 'Edit lock acquired';
        }
    } catch (error) {
        if (error instanceof BuilderApiError && error.status === 423) {
            state.readOnly = true;
            state.lockToken = null;
            state.mode = 'preview';
            state.statusMessage = error.message;
        }
    }
}

async function reloadLatestDraft(): Promise<void> {
    if (!state.bootstrap || state.loadingLatest || state.saving) return;
    if (
        state.dirty &&
        !window.confirm('Reload the latest draft? Your unsaved changes will be discarded.')
    ) {
        return;
    }

    state.loadingLatest = true;
    try {
        const data = await apiJson<BuilderBootstrap>(props.bootstrapUrl);
        store.init(data);
        rightPaneMode.value = 'block';
        state.statusMessage = state.readOnly
            ? `${state.lockOwnerName || 'Another editor'} is editing this page.`
            : `Loaded latest draft v${state.documentRevision}`;
        await syncCanvas();
    } catch (error) {
        state.statusMessage = 'Could not reload the latest draft: ' +
            (error instanceof Error ? error.message : 'request failed');
    } finally {
        state.loadingLatest = false;
    }
}

async function saveDraft(): Promise<void> {
    if (!state.bootstrap) return;
    if (state.readOnly) {
        state.statusMessage = `${state.lockOwnerName || 'Another editor'} is editing this page.`;
        return;
    }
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
        state.dirty = false;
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
    const name = window.prompt('Save block as reusable preset:', `${selectedWidget.value?.label ?? selectedBlock.value.type} Preset`);
    if (!name) return;
    const res = await apiJson<{ name: string }>(state.bootstrap.urls.presets, 'POST', {
        name,
        block: selectedBlock.value,
    });
    state.statusMessage = `Saved preset: ${res.name}`;
}

async function restoreRevision(revisionId: number): Promise<void> {
    if (!state.bootstrap) return;
    if (!window.confirm('Load this revision into the canvas?')) return;
    const res = await apiJson<{ title: string; version: number; document: typeof state.document }>(
        `${state.bootstrap.urls.restore_base}/${revisionId}/restore`,
        'POST',
    );
    state.bootstrap.page.title = res.title;
    state.document = res.document;
    state.selectedId = null;
    store.pushHistory();
    state.statusMessage = `Loaded revision v${res.version}`;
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
        window.alert('Block data must be valid JSON.');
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
    const iframe = canvasFrame.value;
    if (iframe?.contentDocument) {
        const rect = iframe.getBoundingClientRect();
        const x = (event.clientX - rect.left) / scaleFactor.value;
        const y = (event.clientY - rect.top) / scaleFactor.value;
        const hit = iframe.contentDocument.elementFromPoint(x, y);
        const blockEl = hit?.closest('[data-cms-block-id]');
        if (blockEl) {
            position = Number(blockEl.getAttribute('data-cms-block-index')) + 1;
        }
    }
    store.addBlock(type, position);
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

    if (msg.type === 'ready' || msg.type === 'force-sync') {
        void syncCanvas();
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
    } else if (msg.type === 'reorder-block' && typeof msg.payload.blockId === 'string') {
        store.moveBlock(msg.payload.blockId, Number(msg.payload.position ?? 0));
        previewOrderOnCanvas();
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

watch(canvasWrap, (el) => {
    resizeObserver?.disconnect();
    if (!el) return;
    containerWidth.value = Math.max(280, el.clientWidth - 24);
    resizeObserver = new ResizeObserver((entries) => {
        if (entries[0]) containerWidth.value = Math.max(280, entries[0].contentRect.width - 24);
    });
    resizeObserver.observe(el);
});

watch(sidebarRef, (el) => {
    sidebarObserver?.disconnect();
    sidebarHeight.value = el ? el.offsetHeight : null;
    if (!el) return;
    sidebarObserver = new ResizeObserver(() => {
        sidebarHeight.value = el.offsetHeight;
    });
    sidebarObserver.observe(el);
});

onMounted(async () => {
    window.addEventListener('message', onMessage);
    const data = props.initialBootstrap ?? (await apiJson<BuilderBootstrap>(props.bootstrapUrl));
    store.init(data);
    if (data.lock?.ttl_seconds && data.urls?.lock_heartbeat) {
        lockTimer = window.setInterval(() => void heartbeatLock(), Math.max(30, data.lock.ttl_seconds / 3) * 1000);
    }
});

onUnmounted(() => {
    window.removeEventListener('message', onMessage);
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
        <!-- Northstar-Style Clean Header -->
        <div
            class="border-b border-gray-200 dark:border-gray-700"
            style="display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: center; gap: 0.75rem; padding-bottom: 0.75rem; overflow-x: auto;"
        >
            <div style="display: flex; align-items: center; gap: 0.45rem; flex-shrink: 0; white-space: nowrap; justify-self: start;">
                <a :href="state.bootstrap.urls.pages_index" class="text-xs font-semibold text-primary-600 hover:underline">&larr; Pages</a>
                <span class="text-xs text-gray-400">/ visual builder</span>
                <span class="text-gray-300">/</span>
                <h2 class="text-base font-bold tracking-tight" style="margin: 0;">{{ state.bootstrap.page.title }}</h2>
            </div>

            <div style="display: flex; align-items: center; justify-content: center; flex-shrink: 0; justify-self: center;">
                <div class="inline-flex items-center gap-0.5 rounded-md border border-gray-200 bg-white p-0.5 dark:border-gray-700 dark:bg-gray-900">
                    <button
                        type="button"
                        @click="state.viewport = 'desktop'"
                        title="Desktop (1440px)"
                        aria-label="Desktop viewport"
                        :style="state.viewport === 'desktop' ? 'background: #4f46e5; color: #fff;' : ''"
                        class="inline-flex items-center justify-center rounded p-1.5"
                    >
                        <svg width="15" height="15" style="width: 15px; height: 15px; flex-shrink: 0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                    </button>
                    <button
                        type="button"
                        @click="state.viewport = 'tablet'"
                        title="Tablet (768px)"
                        aria-label="Tablet viewport"
                        :style="state.viewport === 'tablet' ? 'background: #4f46e5; color: #fff;' : ''"
                        class="inline-flex items-center justify-center rounded p-1.5"
                    >
                        <svg width="15" height="15" style="width: 15px; height: 15px; flex-shrink: 0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><line x1="18" y1="12" x2="18.01" y2="12"/></svg>
                    </button>
                    <button
                        type="button"
                        @click="state.viewport = 'mobile'"
                        title="Mobile (390px)"
                        aria-label="Mobile viewport"
                        :style="state.viewport === 'mobile' ? 'background: #4f46e5; color: #fff;' : ''"
                        class="inline-flex items-center justify-center rounded p-1.5"
                    >
                        <svg width="15" height="15" style="width: 15px; height: 15px; flex-shrink: 0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2"/><line x1="10" y1="18" x2="14" y2="18"/></svg>
                    </button>
                </div>
            </div>

            <div style="display: flex; flex-wrap: nowrap; align-items: center; gap: 0.35rem; flex-shrink: 0; justify-self: end;">
                <span class="text-xs font-medium" style="white-space: nowrap;" :class="state.dirty ? 'text-amber-500' : 'text-gray-400'">
                    {{ state.dirty ? 'Unsaved changes' : (state.statusMessage || 'All changes saved') }}
                </span>

                <button type="button" @click="store.undo()" :disabled="!canUndo" title="Undo" style="padding: 0.35rem 0.55rem;" class="rounded-lg border border-gray-200 bg-white text-xs font-semibold shadow-sm disabled:opacity-40 dark:border-gray-700 dark:bg-gray-900">Undo</button>
                <button type="button" @click="store.redo()" :disabled="!canRedo" title="Redo" style="padding: 0.35rem 0.55rem;" class="rounded-lg border border-gray-200 bg-white text-xs font-semibold shadow-sm disabled:opacity-40 dark:border-gray-700 dark:bg-gray-900">Redo</button>
                <button type="button" :disabled="!selectedBlock || state.readOnly" @click="saveSelectedAsTemplate()" style="padding: 0.35rem 0.6rem;" class="rounded-lg border border-gray-200 bg-white text-xs font-semibold shadow-sm disabled:opacity-40 dark:border-gray-700 dark:bg-gray-900">Save template</button>
                <button type="button" @click="openInspector('page')" style="padding: 0.35rem 0.6rem;" class="rounded-lg border border-gray-200 bg-white text-xs font-semibold shadow-sm dark:border-gray-700 dark:bg-gray-900">History ({{ state.bootstrap.revisions.length }})</button>
                <button type="button" @click="state.mode = state.mode === 'edit' ? 'preview' : 'edit'" style="padding: 0.35rem 0.6rem;" class="rounded-lg border border-gray-200 bg-white text-xs font-semibold shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    {{ state.mode === 'edit' ? 'Preview' : 'Back to Edit' }}
                </button>
                <div style="position: relative;">
                    <button
                        ref="saveMenuButton"
                        type="button"
                        @click="toggleSaveMenu()"
                        :disabled="state.saving || state.readOnly"
                        aria-haspopup="menu"
                        :aria-expanded="saveMenuOpen"
                        style="padding: 0.35rem 0.75rem; background: #4f46e5; color: #fff; display: inline-flex; align-items: center; gap: 0.3rem;"
                        class="rounded-lg text-xs font-semibold shadow-sm disabled:opacity-40 hover:opacity-95"
                    >
                        {{ state.saving ? 'Saving...' : 'Save' }}
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div v-if="saveMenuOpen" @click="saveMenuOpen = false" style="position: fixed; inset: 0; z-index: 40;"></div>
                    <div
                        v-if="saveMenuOpen"
                        role="menu"
                        :style="{ position: 'fixed', top: saveMenuPos.top + 'px', right: saveMenuPos.right + 'px', zIndex: 50, width: '12rem', overflow: 'hidden' }"
                        class="rounded-xl border border-gray-200 bg-white p-1 shadow-lg dark:border-gray-700 dark:bg-gray-900"
                    >
                        <button
                            type="button"
                            role="menuitem"
                            @click="saveDraft(); saveMenuOpen = false"
                            :disabled="state.saving || state.readOnly"
                            class="w-full rounded-lg px-3 py-2 text-left text-xs font-semibold hover:bg-gray-100 disabled:opacity-40 dark:hover:bg-gray-800"
                        >
                            Save draft
                        </button>
                        <button
                            v-if="state.bootstrap.permissions.canPublish"
                            type="button"
                            role="menuitem"
                            @click="openPublishChecklist(); saveMenuOpen = false"
                            :disabled="state.saving || state.readOnly"
                            class="w-full rounded-lg px-3 py-2 text-left text-xs font-semibold hover:bg-gray-100 disabled:opacity-40 dark:hover:bg-gray-800"
                        >
                            Save &amp; publish
                        </button>
                    </div>
                </div>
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
        <div :style="{ display: 'grid', gridTemplateColumns: workspaceColumns, gap: '0.75rem', alignItems: 'start', minHeight: '76vh' }">
            <!-- Left WIDGETS Card -->
            <aside v-if="state.leftDrawerOpen" ref="sidebarRef" class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900" style="padding: 1rem; min-height: 76vh;">
                <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 0.75rem;">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        {{ state.leftTab === 'widgets' ? 'Widgets' : state.leftTab === 'outline' ? `Outline (${state.document.blocks.length})` : 'Inspector' }}
                    </span>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.25rem;">
                        <button type="button" @click="state.leftTab = 'widgets'; state.inspectorOpen = false" :class="state.leftTab === 'widgets' ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'" class="whitespace-nowrap rounded px-2 py-0.5 text-[10px] font-semibold">Widgets</button>
                        <button type="button" @click="state.leftTab = 'outline'; state.inspectorOpen = false" :class="state.leftTab === 'outline' ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'" class="whitespace-nowrap rounded px-2 py-0.5 text-[10px] font-semibold">Outline</button>
                        <button type="button" @click="openInspector(rightPaneMode)" :class="state.leftTab === 'inspector' ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'" class="whitespace-nowrap rounded px-2 py-0.5 text-[10px] font-semibold">Inspector</button>
                    </div>
                </div>

                <div v-if="state.leftTab === 'widgets'" style="display: flex; flex-direction: column; gap: 0.65rem;">
                    <input v-model="widgetSearch" type="search" placeholder="Search widgets..." style="padding: 0.35rem 0.55rem;" class="w-full rounded-lg border border-gray-200 text-xs dark:border-gray-700 dark:bg-gray-800" />
                    <div style="display: flex; flex-wrap: wrap; gap: 0.3rem;">
                        <button
                            v-for="cat in categories"
                            :key="cat"
                            type="button"
                            @click="selectedCategory = cat"
                            :style="selectedCategory === cat ? 'background: #4f46e5; color: #fff;' : ''"
                            :class="selectedCategory === cat ? '' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'"
                            class="rounded-md px-2 py-1 text-[11px] font-semibold capitalize"
                        >{{ cat }}</button>
                    </div>

                    <div v-if="hasLockedProWidgets" class="rounded-md border border-amber-200 bg-amber-50 px-2.5 py-2 text-[11px] leading-4 text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        Pro widgets are locked.
                        <a v-if="state.bootstrap.urls.licenses" :href="state.bootstrap.urls.licenses" target="_blank" rel="noopener" class="font-semibold underline">Activate a license</a>
                    </div>
                    <div v-if="licenseNotice" class="rounded-md border border-indigo-200 bg-indigo-50 px-2.5 py-2 text-[11px] leading-4 text-indigo-900 dark:border-indigo-900 dark:bg-indigo-950/40 dark:text-indigo-200">
                        {{ licenseNotice }}
                        <a v-if="state.bootstrap.urls.licenses" :href="state.bootstrap.urls.licenses" target="_blank" rel="noopener" class="font-semibold underline">Open Licenses</a>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 0.45rem; max-height: 58vh; overflow-y: scroll; padding-right: 0.25rem; scrollbar-width: thin;">
                        <div
                            v-for="w in filteredWidgets"
                            :key="w.type"
                            role="button"
                            tabindex="0"
                            :title="isWidgetLocked(w) ? `${w.label} â€” Pro license required` : w.label"
                            :draggable="!state.readOnly && !isWidgetLocked(w)"
                            @dragstart="onWidgetDragStart($event, w.type)"
                            @dragend="draggingType = null"
                            @click="addWidget(w)"
                            style="display: flex; align-items: center; gap: 0.6rem; padding: 0.5rem 0.65rem; user-select: none;"
                            :class="isWidgetLocked(w)
                                ? 'w-full cursor-not-allowed rounded-lg border border-amber-200 bg-amber-50/60 text-left text-xs font-semibold opacity-80 dark:border-amber-900 dark:bg-amber-950/30'
                                : 'w-full cursor-grab rounded-lg border border-gray-200 text-left text-xs font-semibold hover:border-indigo-400 dark:border-gray-700 dark:bg-gray-800'"
                        >
                            <span style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 6px; font-size: 0.75rem; pointer-events: none;" class="bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300">{{ isWidgetLocked(w) ? 'Ã—' : '+' }}</span>
                            <span class="flex-1 truncate" style="pointer-events: none;">{{ w.label }}</span>
                            <span v-if="w.requires_product" class="rounded px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide" :class="isWidgetLocked(w) ? 'bg-amber-200 text-amber-900 dark:bg-amber-900 dark:text-amber-100' : 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-200'">Pro</span>
                        </div>
                    </div>
                </div>

                <div v-else-if="state.leftTab === 'outline'" style="display: flex; flex-direction: column; gap: 0.35rem; max-height: 64vh; overflow-y: auto;">
                    <div
                        v-for="blk in state.document.blocks"
                        :key="blk.id"
                        :draggable="!state.readOnly"
                        @dragstart="onOutlineDragStart($event, blk.id)"
                        @dragover.prevent="onOutlineDragOver(blk.id)"
                        @drop.prevent="onOutlineDrop(blk.id)"
                        @dragend="onOutlineDragEnd()"
                        @click="state.selectedId = blk.id; openInspector('block')"
                        :style="state.selectedId === blk.id ? 'background: #4f46e5; color: #fff; border-color: #4f46e5;' : ''"
                        :class="[
                            'cursor-pointer rounded-lg border border-gray-200 text-xs font-medium dark:border-gray-700',
                            outlineDragOverId === blk.id ? 'ring-2 ring-indigo-400' : '',
                            outlineDragId === blk.id ? 'opacity-50' : '',
                        ]"
                        style="display: flex; align-items: center; gap: 0.45rem; padding: 0.45rem 0.65rem;"
                    >
                        <span style="cursor: grab; flex-shrink: 0; user-select: none;" title="Drag to reorder">&#8942;&#8942;</span>
                        <span class="flex-1 truncate capitalize">{{ blk.type }}</span>
                        <button type="button" draggable="false" :disabled="state.readOnly" @dragstart.stop.prevent @click.stop="store.deleteBlock(blk.id)" class="px-1 font-bold disabled:opacity-30">&times;</button>
                    </div>
                </div>
                <div v-else-if="state.leftTab === 'inspector'">
                <div style="display: flex; align-items: center; justify-content: flex-end; margin-bottom: 0.75rem; padding-bottom: 0.6rem;" class="border-b border-gray-200 dark:border-gray-700">
                    <div style="display: flex; gap: 0.25rem;">
                        <button type="button" @click="rightPaneMode = 'page'" :style="rightPaneMode === 'page' ? 'background: #4f46e5; color: #fff;' : ''" class="rounded px-2 py-0.5 text-[10px] font-semibold">Page</button>
                        <button type="button" @click="rightPaneMode = 'block'" :style="rightPaneMode === 'block' ? 'background: #4f46e5; color: #fff;' : ''" class="rounded px-2 py-0.5 text-[10px] font-semibold">Block</button>
                    </div>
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
                    :can-lock="state.bootstrap.permissions.canLock"
                    :media-upload-url="state.bootstrap.urls.media"
                    :csrf-token="csrfToken"
                    @update:active-tab="state.inspectorTab = $event"
                    @update:style-state="state.styleState = $event"
                    @update-field="(f, v) => store.updateField(selectedBlock!.id, f, v)"
                    @update-style="(p, v) => store.updateStyle(selectedBlock!.id, p, v)"
                    @update-anchor="(v) => { selectedBlock!.anchor = v; store.pushHistory(); }"
                    @update-interaction="(k, v) => { selectedBlock!.data.interactions = { ...((selectedBlock!.data.interactions as any) ?? {}), [k]: v }; store.pushHistory(); }"
                    @toggle-lock="(k) => { selectedBlock!.locks = { ...(selectedBlock!.locks ?? {}), [k]: !selectedBlock!.locks?.[k] }; store.pushHistory(); }"
                    @attach-class="(slug) => { selectedBlock!.global_classes = Array.from(new Set([...(selectedBlock!.global_classes ?? []), slug])); store.pushHistory(); }"
                    @detach-class="(slug) => { selectedBlock!.global_classes = (selectedBlock!.global_classes ?? []).filter((s) => s !== slug); store.pushHistory(); }"
                    @apply-raw-json="(d) => { selectedBlock!.data = d; store.pushHistory(); }"
                    @duplicate="store.duplicateBlock(selectedBlock.id)"
                    @delete="store.deleteBlock(selectedBlock.id)"
                />
                <p v-else class="py-6 text-center text-xs text-gray-400">
                    {{ state.readOnly ? 'This page is read only while another editor holds the lock.' : 'Select a block on the canvas to inspect its settings.' }}
                </p>
            
                </div>
            </aside>

            <!-- Center Canvas Column -->
            <section class="min-w-0" style="overflow: hidden;">
                <div ref="canvasWrap" class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900" :style="{ height: sidebarHeight ? sidebarHeight + 'px' : '76vh' }" style="padding: 0.65rem 0.5rem 0.5rem; display: flex; flex-direction: column; min-height: 76vh;">
                    <div
                        style="display: flex; align-items: center; justify-content: space-between; padding: 0 0.35rem 0.55rem; margin-bottom: 0.55rem; font-size: 0.75rem; flex-shrink: 0;"
                        class="border-b border-gray-200 text-gray-400 dark:border-gray-700"
                    >
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Canvas</span>
                        <span>{{ state.bootstrap.page.slug }}</span>
                    </div>

                    <div
                        class="mx-auto overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700"
                        :style="{
                            position: 'relative',
                            width: state.viewport === 'desktop' ? '100%' : Math.round(targetWidth * scaleFactor) + 'px',
                            height: 'auto',
                            flex: '1 1 auto',
                            minHeight: 0,
                        }"
                    >
                        <iframe
                            ref="canvasFrame"
                            :src="state.bootstrap.urls.canvas"
                            @load="syncCanvas()"
                            title="Vue Visual Page Builder Canvas"
                            class="border-0 bg-white"
                            :style="state.viewport === 'desktop'
                                ? { width: '100%', height: '100%' }
                                : {
                                    width: targetWidth + 'px',
                                    height: `calc(100% / ${scaleFactor})`,
                                    transform: `scale(${scaleFactor})`,
                                    transformOrigin: 'top left',
                                }"
                        ></iframe>
                        <div
                            v-show="draggingType !== null"
                            @dragover.prevent
                            @drop.prevent="handleCanvasDrop($event)"
                            style="position: absolute; inset: 0; z-index: 50; border: 3px dashed #4f46e5; background: rgba(79,70,229,0.12); display: flex; align-items: center; justify-content: center;"
                        >
                            <span style="background: #4f46e5; color: #fff; padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.8125rem; font-weight: 700; box-shadow: 0 4px 12px rgba(79,70,229,0.35); pointer-events: none;">
                                Drop {{ draggingType }} widget here
                            </span>
                        </div>
                    </div>
                </div>
            </section>


        </div>

        <TemplateLibraryModal
            :open="libraryModalOpen"
            :templates="state.bootstrap?.templates ?? []"
            :marketplace-url="state.bootstrap?.urls.marketplace ?? ''"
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
    </div>
    <div v-else class="p-8 text-center text-xs text-gray-500">Loading Vue Visual Builder...</div>
</template>

