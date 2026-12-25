<script setup lang="ts">
import { onUnmounted, ref, watch } from 'vue';
import type { Viewport } from './types';

defineProps<{
    canvasUrl: string;
    pageSlug: string;
    viewport: Viewport;
    targetWidth: number;
    scaleFactor: number;
    sidebarHeight: number | null;
    draggingType: string | null;
}>();

const emit = defineEmits<{
    (e: 'iframeLoad'): void;
    (e: 'canvasDrop', event: DragEvent): void;
    (e: 'containerResize', width: number): void;
}>();

const canvasWrap = ref<HTMLElement | null>(null);
const canvasFrame = ref<HTMLIFrameElement | null>(null);
let resizeObserver: ResizeObserver | null = null;

watch(canvasWrap, (el) => {
    resizeObserver?.disconnect();
    if (!el) return;
    emit('containerResize', Math.max(280, el.clientWidth - 24));
    resizeObserver = new ResizeObserver((entries) => {
        if (entries[0]) emit('containerResize', Math.max(280, entries[0].contentRect.width - 24));
    });
    resizeObserver.observe(el);
});

onUnmounted(() => {
    resizeObserver?.disconnect();
});

defineExpose({
    getIframe: () => canvasFrame.value,
});
</script>

<template>
    <section class="min-w-0" style="overflow: hidden;">
        <div
            ref="canvasWrap"
            class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900"
            :style="{ height: sidebarHeight ? sidebarHeight + 'px' : '76vh' }"
            style="padding: 0.65rem 0.5rem 0.5rem; display: flex; flex-direction: column; min-height: 76vh;"
        >
            <div
                style="display: flex; align-items: center; justify-content: space-between; padding: 0 0.35rem 0.55rem; margin-bottom: 0.55rem; font-size: 0.75rem; flex-shrink: 0;"
                class="border-b border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-300"
            >
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Canvas</span>
                <span>{{ pageSlug }}</span>
            </div>

            <div
                class="mx-auto overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700"
                :style="{
                    position: 'relative',
                    width: viewport === 'desktop' ? '100%' : Math.round(targetWidth * scaleFactor) + 'px',
                    height: 'auto',
                    flex: '1 1 auto',
                    minHeight: 0,
                }"
            >
                <iframe
                    ref="canvasFrame"
                    :src="canvasUrl"
                    @load="emit('iframeLoad')"
                    title="Vue Visual Page Builder Canvas"
                    class="border-0 bg-white"
                    :style="viewport === 'desktop'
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
                    @drop.prevent="emit('canvasDrop', $event)"
                    style="position: absolute; inset: 0; z-index: 50; border: 3px dashed #4f46e5; background: rgba(79,70,229,0.12); display: flex; align-items: center; justify-content: center;"
                >
                    <span style="background: #4f46e5; color: #fff; padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.8125rem; font-weight: 700; box-shadow: 0 4px 12px rgba(79,70,229,0.35); pointer-events: none;">
                        Drop {{ draggingType }} widget here
                    </span>
                </div>
            </div>
        </div>
    </section>
</template>
