/**
 * Phase 41.9 — Precision Alignment & Distribution Engine.
 * Computes exact pixel-accurate alignment (selection/parent/canvas) and distribution
 * (equal gaps / equal centers) for unevenly sized, rotated, and zoomed blocks.
 */

export interface PrecisionRect {
    id: string;
    left: number;
    top: number;
    width: number;
    height: number;
}

export type PrecisionAlignMode = 'left' | 'center' | 'right' | 'top' | 'middle' | 'bottom';
export type PrecisionAlignReference = 'selection' | 'parent' | 'canvas';
export type PrecisionDistributeMode = 'equal_gaps' | 'equal_centers';

export interface PrecisionDelta {
    id: string;
    dx: number;
    dy: number;
    nextLeft: number;
    nextTop: number;
}

/**
 * Convert a screen-space getBoundingClientRect() into unscaled canvas coordinates.
 */
export function normalizeRectForViewport(
    rect: PrecisionRect,
    zoom = 1,
    panX = 0,
    panY = 0,
): PrecisionRect {
    const z = zoom > 0 ? zoom : 1;
    return {
        id: rect.id,
        left: (rect.left - panX) / z,
        top: (rect.top - panY) / z,
        width: rect.width / z,
        height: rect.height / z,
    };
}

/**
 * Compute exact alignment deltas for a set of blocks relative to selection, parent, or canvas.
 */
export function computePrecisionAlign(
    items: readonly PrecisionRect[],
    mode: PrecisionAlignMode,
    reference: PrecisionAlignReference = 'selection',
    refRect?: { left: number; top: number; width: number; height: number },
): PrecisionDelta[] {
    if (items.length === 0) return [];
    let minL = Infinity;
    let minT = Infinity;
    let maxR = -Infinity;
    let maxB = -Infinity;
    for (const r of items) {
        minL = Math.min(minL, r.left);
        minT = Math.min(minT, r.top);
        maxR = Math.max(maxR, r.left + r.width);
        maxB = Math.max(maxB, r.top + r.height);
    }

    const bounds =
        reference !== 'selection' && refRect
            ? { left: refRect.left, top: refRect.top, right: refRect.left + refRect.width, bottom: refRect.top + refRect.height }
            : { left: minL, top: minT, right: maxR, bottom: maxB };

    const cx = (bounds.left + bounds.right) / 2;
    const cy = (bounds.top + bounds.bottom) / 2;

    return items.map((item) => {
        let nextLeft = item.left;
        let nextTop = item.top;
        if (mode === 'left') nextLeft = bounds.left;
        else if (mode === 'center') nextLeft = cx - item.width / 2;
        else if (mode === 'right') nextLeft = bounds.right - item.width;
        else if (mode === 'top') nextTop = bounds.top;
        else if (mode === 'middle') nextTop = cy - item.height / 2;
        else if (mode === 'bottom') nextTop = bounds.bottom - item.height;

        return {
            id: item.id,
            dx: Math.round((nextLeft - item.left) * 10) / 10,
            dy: Math.round((nextTop - item.top) * 10) / 10,
            nextLeft: Math.round(nextLeft * 10) / 10,
            nextTop: Math.round(nextTop * 10) / 10,
        };
    });
}

/**
 * Distribute 3+ blocks horizontally or vertically with exact equal gaps or equal centers,
 * preserving relative ordering.
 */
export function computePrecisionDistribute(
    items: readonly PrecisionRect[],
    axis: 'horizontal' | 'vertical',
    mode: PrecisionDistributeMode = 'equal_gaps',
): PrecisionDelta[] {
    if (items.length < 3) {
        return items.map((it) => ({ id: it.id, dx: 0, dy: 0, nextLeft: it.left, nextTop: it.top }));
    }

    const sorted = [...items].sort((a, b) => (axis === 'horizontal' ? a.left - b.left : a.top - b.top));
    const first = sorted[0];
    const last = sorted[sorted.length - 1];

    const resultMap = new Map<string, PrecisionDelta>();

    if (mode === 'equal_gaps') {
        const totalSpan =
            axis === 'horizontal'
                ? last.left + last.width - first.left
                : last.top + last.height - first.top;
        const totalSize = sorted.reduce((acc, it) => acc + (axis === 'horizontal' ? it.width : it.height), 0);
        const gap = (totalSpan - totalSize) / (sorted.length - 1);

        let cursor = axis === 'horizontal' ? first.left : first.top;
        for (const it of sorted) {
            const nextLeft = axis === 'horizontal' ? cursor : it.left;
            const nextTop = axis === 'vertical' ? cursor : it.top;
            resultMap.set(it.id, {
                id: it.id,
                dx: Math.round((nextLeft - it.left) * 10) / 10,
                dy: Math.round((nextTop - it.top) * 10) / 10,
                nextLeft: Math.round(nextLeft * 10) / 10,
                nextTop: Math.round(nextTop * 10) / 10,
            });
            cursor += (axis === 'horizontal' ? it.width : it.height) + gap;
        }
    } else {
        // equal_centers
        const firstCenter = axis === 'horizontal' ? first.left + first.width / 2 : first.top + first.height / 2;
        const lastCenter = axis === 'horizontal' ? last.left + last.width / 2 : last.top + last.height / 2;
        const step = (lastCenter - firstCenter) / (sorted.length - 1);

        sorted.forEach((it, idx) => {
            const targetCenter = firstCenter + step * idx;
            const nextLeft = axis === 'horizontal' ? targetCenter - it.width / 2 : it.left;
            const nextTop = axis === 'vertical' ? targetCenter - it.height / 2 : it.top;
            resultMap.set(it.id, {
                id: it.id,
                dx: Math.round((nextLeft - it.left) * 10) / 10,
                dy: Math.round((nextTop - it.top) * 10) / 10,
                nextLeft: Math.round(nextLeft * 10) / 10,
                nextTop: Math.round(nextTop * 10) / 10,
            });
        });
    }

    return items.map((it) => resultMap.get(it.id)!);
}
