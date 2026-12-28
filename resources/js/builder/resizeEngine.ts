export type ResizeDirection = 'n' | 's' | 'e' | 'w' | 'ne' | 'nw' | 'se' | 'sw';

export interface ResizeOptions {
    minW?: number;
    minH?: number;
    maxW?: number;
    maxH?: number;
    lockAspect?: boolean;
    fromCenter?: boolean;
    snapStep?: number;
}

export interface ResizeResult {
    width: number | null;
    height: number | null;
}

function snap(val: number, step: number): number {
    return step > 1 ? Math.round(val / step) * step : Math.round(val);
}

/**
 * Pure 8-direction resize geometry calculator with min/max constraints,
 * optional grid snapping, and Shift proportional aspect-ratio locking.
 */
export function computeResizeGeometry(
    dir: ResizeDirection,
    startW: number,
    startH: number,
    dx: number,
    dy: number,
    opts: ResizeOptions = {},
): ResizeResult {
    const minW = opts.minW ?? 32;
    const minH = opts.minH ?? 24;
    const maxW = opts.maxW ?? 4096;
    const maxH = opts.maxH ?? 4096;
    const step = opts.snapStep ?? 8;
    const ratio = startH > 0 ? startW / startH : 1;
    const isCorner = dir.length === 2;

    let width: number | null = null;
    let height: number | null = null;

    const mul = opts.fromCenter ? 2 : 1;
    if (dir.includes('e')) width = snap(startW + dx * mul, step);
    if (dir.includes('w')) width = snap(startW - dx * mul, step);
    if (dir.includes('s')) height = snap(startH + dy * mul, step);
    if (dir.includes('n')) height = snap(startH - dy * mul, step);

    if (width !== null) width = Math.min(maxW, Math.max(minW, width));
    if (height !== null) height = Math.min(maxH, Math.max(minH, height));

    if (isCorner && opts.lockAspect && width !== null) {
        height = Math.min(maxH, Math.max(minH, Math.round(width / ratio)));
    }

    return { width, height };
}
