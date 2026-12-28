/**
 * Phase 41.3 — Professional Canvas Zoom & Pan Engine.
 * Pure viewport transform math kept strictly separate from block CSS.
 */

export const MIN_ZOOM = 0.1;
export const MAX_ZOOM = 4.0;
export const ZOOM_PRESETS = [0.5, 0.75, 1, 1.5, 2, 4] as const;

export interface ViewportTransform {
    zoom: number;
    panX: number;
    panY: number;
}

export function clampZoom(zoom: number): number {
    if (!Number.isFinite(zoom)) return 1;
    const clamped = Math.min(MAX_ZOOM, Math.max(MIN_ZOOM, zoom));
    return Math.round(clamped * 1000) / 1000;
}

/**
 * Zoom around a pointer coordinate (relative to the viewport container)
 * so the canvas point directly under the pointer stays stationary.
 */
export function zoomAroundPoint(
    state: ViewportTransform,
    targetZoom: number,
    pointerX: number,
    pointerY: number,
): ViewportTransform {
    const nextZoom = clampZoom(targetZoom);
    const canvasX = (pointerX - state.panX) / state.zoom;
    const canvasY = (pointerY - state.panY) / state.zoom;
    return {
        zoom: nextZoom,
        panX: Math.round((pointerX - canvasX * nextZoom) * 100) / 100,
        panY: Math.round((pointerY - canvasY * nextZoom) * 100) / 100,
    };
}

/**
 * Step zoom in or out smoothly using standard 10%-400% increments.
 */
export function stepZoom(currentZoom: number, direction: 'in' | 'out'): number {
    const steps = [0.1, 0.25, 0.5, 0.75, 1, 1.25, 1.5, 2, 3, 4];
    if (direction === 'in') {
        const next = steps.find((s) => s > currentZoom + 0.001);
        return next ?? MAX_ZOOM;
    }
    const prev = [...steps].reverse().find((s) => s < currentZoom - 0.001);
    return prev ?? MIN_ZOOM;
}

/**
 * Compute zoom and pan to fit a content box inside the viewport container.
 */
export function computeFitToScreen(
    containerW: number,
    containerH: number,
    contentW: number,
    contentH: number,
    padding = 32,
): ViewportTransform {
    if (containerW <= 0 || containerH <= 0 || contentW <= 0 || contentH <= 0) {
        return { zoom: 1, panX: 0, panY: 0 };
    }
    const availW = Math.max(1, containerW - padding * 2);
    const availH = Math.max(1, containerH - padding * 2);
    const zoom = clampZoom(Math.min(availW / contentW, availH / contentH, 1));
    const panX = Math.round(((containerW - contentW * zoom) / 2) * 100) / 100;
    const panY = Math.round(Math.max(padding / 2, (containerH - contentH * zoom) / 2) * 100) / 100;
    return { zoom, panX, panY };
}

/**
 * Compute zoom and pan to focus a selected block rect inside the viewport container.
 */
export function computeFitToRect(
    containerW: number,
    containerH: number,
    rect: { left: number; top: number; width: number; height: number },
    padding = 48,
): ViewportTransform {
    if (containerW <= 0 || containerH <= 0 || rect.width <= 0 || rect.height <= 0) {
        return { zoom: 1, panX: 0, panY: 0 };
    }
    const availW = Math.max(1, containerW - padding * 2);
    const availH = Math.max(1, containerH - padding * 2);
    const zoom = clampZoom(Math.min(availW / rect.width, availH / rect.height, 2));
    const rectCx = rect.left + rect.width / 2;
    const rectCy = rect.top + rect.height / 2;
    const panX = Math.round((containerW / 2 - rectCx * zoom) * 100) / 100;
    const panY = Math.round((containerH / 2 - rectCy * zoom) * 100) / 100;
    return { zoom, panX, panY };
}

/**
 * Map a viewport-relative pointer coordinate back into unscaled canvas coordinates.
 */
export function clientToCanvasPoint(
    pointerX: number,
    pointerY: number,
    state: ViewportTransform,
): { x: number; y: number } {
    return {
        x: (pointerX - state.panX) / state.zoom,
        y: (pointerY - state.panY) / state.zoom,
    };
}
