<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { DEVICE_PRESETS, viewportForWidth, type DevicePreset } from './responsiveStyle';
import type { Viewport } from './types';
import {
    clampZoom,
    computeFitToRect,
    computeFitToScreen,
    stepZoom,
    zoomAroundPoint,
    type ViewportTransform,
} from './canvasViewport';

const props = defineProps<{
    canvasUrl: string;
    pageSlug: string;
    viewport: Viewport;
    targetWidth: number;
    scaleFactor: number;
    draggingType: string | null;
    devicePresetId?: string;
}>();

const emit = defineEmits<{
    (e: 'iframeLoad'): void;
    (e: 'canvasDrop', event: DragEvent): void;
    (e: 'containerResize', width: number): void;
    (e: 'selectDevice', payload: { id: DevicePreset['id']; width: number; viewport: Viewport }): void;
}>();

const canvasWrap = ref<HTMLElement | null>(null);
const stageHost = ref<HTMLElement | null>(null);
const canvasFrame = ref<HTMLIFrameElement | null>(null);
let resizeObserver: ResizeObserver | null = null;

// Phase 41.3 — Pure viewport transform (never saved as block CSS)
const vp = ref<ViewportTransform>({ zoom: 1, panX: 0, panY: 0 });
const spaceHeld = ref(false);
const isPanning = ref(false);
let panStart: { x: number; y: number; origPanX: number; origPanY: number } | null = null;

const zoomPercent = computed(() => Math.round(vp.value.zoom * 100));

function setZoom(nextZoom: number, pointerX?: number, pointerY?: number): void {
    const host = stageHost.value;
    if (host && pointerX !== undefined && pointerY !== undefined) {
        vp.value = zoomAroundPoint(vp.value, nextZoom, pointerX, pointerY);
        return;
    }
    const cx = host ? host.clientWidth / 2 : 0;
    const cy = host ? host.clientHeight / 2 : 0;
    vp.value = zoomAroundPoint(vp.value, nextZoom, cx, cy);
}

function zoomIn(): void {
    setZoom(stepZoom(vp.value.zoom, 'in'));
}

function zoomOut(): void {
    setZoom(stepZoom(vp.value.zoom, 'out'));
}

function resetZoom(): void {
    vp.value = { zoom: 1, panX: 0, panY: 0 };
}

function fitToScreen(): void {
    const host = stageHost.value;
    if (!host) return;
    const contentW = props.viewport === 'desktop' ? host.clientWidth : Math.round(props.targetWidth * props.scaleFactor);
    const contentH = host.clientHeight;
    vp.value = computeFitToScreen(host.clientWidth, host.clientHeight, contentW, contentH, 24);
}

function fitSelected(): void {
    const host = stageHost.value;
    const iframe = canvasFrame.value;
    if (!host || !iframe?.contentDocument) return;
    const sel = iframe.contentDocument.querySelector('[data-cms-selected="true"]') as HTMLElement | null;
    if (!sel) return;
    const r = sel.getBoundingClientRect();
    if (r.width <= 0 || r.height <= 0) return;
    vp.value = computeFitToRect(host.clientWidth, host.clientHeight, {
        left: r.left,
        top: r.top,
        width: r.width,
        height: r.height,
    });
}

function onWheel(e: WheelEvent): void {
    if (!e.ctrlKey && !e.metaKey) return;
    e.preventDefault();
    const host = stageHost.value;
    if (!host) return;
    const rect = host.getBoundingClientRect();
    const px = e.clientX - rect.left;
    const py = e.clientY - rect.top;
    const factor = e.deltaY < 0 ? 1.12 : 0.89;
    vp.value = zoomAroundPoint(vp.value, clampZoom(vp.value.zoom * factor), px, py);
}

function onPointerDown(e: PointerEvent): void {
    const isMiddle = e.button === 1;
    const isSpaceDrag = e.button === 0 && spaceHeld.value;
    if (!isMiddle && !isSpaceDrag) return;
    e.preventDefault();
    isPanning.value = true;
    panStart = { x: e.clientX, y: e.clientY, origPanX: vp.value.panX, origPanY: vp.value.panY };
}

function onWindowPointerMove(e: PointerEvent): void {
    if (!panStart) return;
    vp.value = {
        ...vp.value,
        panX: Math.round(panStart.origPanX + (e.clientX - panStart.x)),
        panY: Math.round(panStart.origPanY + (e.clientY - panStart.y)),
    };
}

function onWindowPointerUp(): void {
    if (!panStart) return;
    panStart = null;
    isPanning.value = false;
}

function onWindowKeyDown(e: KeyboardEvent): void {
    if (e.code === 'Space') {
        const tag = (e.target as HTMLElement | null)?.tagName ?? '';
        const editable = (e.target as HTMLElement | null)?.isContentEditable;
        if (tag !== 'INPUT' && tag !== 'TEXTAREA' && tag !== 'SELECT' && !editable) {
            spaceHeld.value = true;
        }
    }
}

function onWindowKeyUp(e: KeyboardEvent): void {
    if (e.code === 'Space') {
        spaceHeld.value = false;
    }
}

watch(canvasWrap, (el) => {
    resizeObserver?.disconnect();
    if (!el) return;
    emit('containerResize', Math.max(280, el.clientWidth - 24));
    resizeObserver = new ResizeObserver((entries) => {
        if (entries[0]) emit('containerResize', Math.max(280, entries[0].contentRect.width - 24));
    });
    resizeObserver.observe(el);
});

onMounted(() => {
    window.addEventListener('pointermove', onWindowPointerMove);
    window.addEventListener('pointerup', onWindowPointerUp);
    window.addEventListener('pointercancel', onWindowPointerUp);
    window.addEventListener('keydown', onWindowKeyDown);
    window.addEventListener('keyup', onWindowKeyUp);
});

onUnmounted(() => {
    resizeObserver?.disconnect();
    window.removeEventListener('pointermove', onWindowPointerMove);
    window.removeEventListener('pointerup', onWindowPointerUp);
    window.removeEventListener('pointercancel', onWindowPointerUp);
    window.removeEventListener('keydown', onWindowKeyDown);
    window.removeEventListener('keyup', onWindowKeyUp);
});

defineExpose({
    getIframe: () => canvasFrame.value,
    setZoom,
    resetZoom,
    fitToScreen,
    fitSelected,
    getTransform: () => ({ ...vp.value }),
});
</script>

<template>
    <section class="min-w-0" style="overflow: hidden;">
        <div
            ref="canvasWrap"
            class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900"
            style="padding: 0.65rem 0.5rem 0.5rem; display: flex; flex-direction: column; height: 100%; min-height: 680px;"
        >
            <div
                style="display: flex; align-items: center; justify-content: space-between; padding: 0 0.35rem 0.55rem; margin-bottom: 0.55rem; font-size: 0.75rem; flex-shrink: 0;"
                class="border-b border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-300"
            >
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Canvas</span>
                <span>{{ pageSlug }}</span>
            </div>

            <div
                ref="stageHost"
                class="mx-auto overflow-hidden rounded-xl border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-950"
                @wheel="onWheel"
                @pointerdown="onPointerDown"
                :style="{
                    position: 'relative',
                    width: viewport === 'desktop' ? '100%' : Math.round(targetWidth * scaleFactor) + 'px',
                    height: 'auto',
                    flex: '1 1 auto',
                    minHeight: 0,
                    cursor: isPanning ? 'grabbing' : (spaceHeld ? 'grab' : 'default'),
                }"
            >
                <div
                    data-canvas-viewport-stage="true"
                    :style="{
                        width: '100%',
                        height: '100%',
                        transform: `translate(${vp.panX}px, ${vp.panY}px) scale(${vp.zoom})`,
                        transformOrigin: '0 0',
                    }"
                >
                    <iframe
                        ref="canvasFrame"
                        :src="canvasUrl"
                        @load="emit('iframeLoad')"
                        title="Vue Visual Page Builder Canvas"
                        class="border-0 bg-white"
                        :style="viewport === 'desktop' && (!devicePresetId || devicePresetId === 'desktop')
                            ? { width: '100%', height: '100%' }
                            : {
                                width: targetWidth + 'px',
                                height: `calc(100% / ${scaleFactor})`,
                                transform: `scale(${scaleFactor})`,
                                transformOrigin: 'top left',
                            }"
                    ></iframe>
                </div>

                <!-- Pan capture overlay when Space is held or panning -->
                <div
                    v-show="spaceHeld || isPanning"
                    @pointerdown="onPointerDown"
                    style="position: absolute; inset: 0; z-index: 40;"
                    :style="{ cursor: isPanning ? 'grabbing' : 'grab' }"
                ></div>

                <div
                    v-show="draggingType !== null"
                    @dragover.prevent
                    @drop.prevent="emit('canvasDrop', $event)"
                    style="position: absolute; inset: 0; z-index: 50; border: 3px dashed #4f46e5; background: rgba(79,70,229,0.12); display: flex; align-items: center; justify-content: center;"
                >
                    <span style="background: #4f46e5; color: #fff; padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.8125rem; font-weight: 700; box-shadow: 0 4px 12px rgba(79,70,229,0.35); pointer-events: none;">
                        Drop {{ draggingType }} widget here
                    </span>
                </div>

                <!-- Floating Device Preview Toolbar (Phase 8) -->
                <div
                    data-device-toolbar="true"
                    role="toolbar"
                    aria-label="Device Preview Presets"
                    class="flex items-center gap-1 rounded-lg border border-gray-200 bg-white/95 px-2 py-1 text-[10px] font-semibold text-gray-700 shadow-md backdrop-blur dark:border-gray-700 dark:bg-gray-900/95 dark:text-gray-200"
                    style="position: absolute; left: 12px; bottom: 52px; z-index: 60;"
                >
                    <button
                        v-for="preset in DEVICE_PRESETS"
                        :key="preset.id"
                        type="button"
                        :data-device-preset="preset.id"
                        :title="`${preset.label} (${preset.width}×${preset.height})`"
                        @click="emit('selectDevice', { id: preset.id, width: preset.width, viewport: preset.viewport })"
                        class="rounded px-1.5 py-0.5 transition"
                        :class="(props.devicePresetId ?? (props.viewport === 'mobile' ? 'mobile' : props.viewport === 'tablet' ? 'tablet' : 'desktop')) === preset.id
                            ? 'bg-primary-600 text-white'
                            : 'hover:bg-gray-100 dark:hover:bg-gray-800'"
                    >
                        {{ preset.width }}px
                    </button>
                    <span class="mx-0.5 h-3.5 w-px bg-gray-200 dark:bg-gray-700"></span>
                    <input
                        type="number"
                        min="280"
                        max="2560"
                        step="10"
                        data-device-custom-width="true"
                        aria-label="Custom viewport width"
                        :value="Math.round(targetWidth)"
                        @change="(e) => {
                            const w = Math.min(2560, Math.max(280, parseInt((e.target as HTMLInputElement).value, 10) || 1440));
                            emit('selectDevice', { id: 'custom', width: w, viewport: viewportForWidth(w) });
                        }"
                        class="w-14 rounded border border-gray-300 bg-transparent px-1 py-0.5 text-center font-mono text-[10px] dark:border-gray-600"
                    />
                </div>

                <!-- Floating Zoom & Pan Toolbar -->
                <div
                    data-zoom-toolbar="true"
                    role="toolbar"
                    aria-label="Canvas Zoom Controls"
                    class="flex items-center gap-1 rounded-lg border border-gray-200 bg-white/95 px-2 py-1 text-[11px] font-semibold text-gray-700 shadow-md backdrop-blur dark:border-gray-700 dark:bg-gray-900/95 dark:text-gray-200"
                    style="position: absolute; right: 12px; bottom: 12px; z-index: 60;"
                >
                    <button type="button" data-zoom-out="true" title="Zoom Out" @click="zoomOut" class="rounded px-1.5 py-0.5 hover:bg-gray-100 dark:hover:bg-gray-800">−</button>
                    <button
                        type="button"
                        data-zoom-pct="true"
                        title="Double-click to reset zoom to 100%"
                        @dblclick="resetZoom"
                        class="min-w-[44px] rounded px-1 py-0.5 text-center font-mono hover:bg-gray-100 dark:hover:bg-gray-800"
                    >
                        {{ zoomPercent }}%
                    </button>
                    <button type="button" data-zoom-in="true" title="Zoom In" @click="zoomIn" class="rounded px-1.5 py-0.5 hover:bg-gray-100 dark:hover:bg-gray-800">+</button>
                    <span class="mx-0.5 h-3.5 w-px bg-gray-200 dark:bg-gray-700"></span>
                    <button type="button" data-zoom-reset="true" title="Reset Zoom (100%)" @click="resetZoom" class="rounded px-1.5 py-0.5 text-[10px] hover:bg-gray-100 dark:hover:bg-gray-800">100%</button>
                    <button type="button" data-zoom-fit="true" title="Fit Canvas to Screen" @click="fitToScreen" class="rounded px-1.5 py-0.5 text-[10px] hover:bg-gray-100 dark:hover:bg-gray-800">Fit</button>
                    <button type="button" data-zoom-fit-selected="true" title="Fit Selected Block" @click="fitSelected" class="rounded px-1.5 py-0.5 text-[10px] hover:bg-gray-100 dark:hover:bg-gray-800">Focus</button>
                </div>
            </div>
        </div>
    </section>
</template>
