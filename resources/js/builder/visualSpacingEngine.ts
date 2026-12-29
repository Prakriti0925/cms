import type { Breakpoint } from './types';

export type SpacingKind = 'margin' | 'padding';
export type SpacingEdge = 'top' | 'right' | 'bottom' | 'left';

export interface BreakpointSnapConfig {
    gridSize: number;
    thresholdPx: number;
}

/**
 * Returns breakpoint-specific snapping defaults for Desktop (base), Tablet, and Mobile.
 */
export function getBreakpointSnapConfig(bp: Breakpoint): BreakpointSnapConfig {
    if (bp === 'mobile') return { gridSize: 4, thresholdPx: 4 };
    if (bp === 'tablet') return { gridSize: 8, thresholdPx: 5 };
    return { gridSize: 8, thresholdPx: 6 };
}

export function parseSpacingPx(val: string | undefined | null): number {
    if (!val || typeof val !== 'string') return 0;
    const trimmed = val.trim();
    const px = trimmed.match(/^(-?\d+(?:\.\d+)?)px$/i);
    if (px) return Math.round(parseFloat(px[1]));
    const rem = trimmed.match(/^(-?\d+(?:\.\d+)?)rem$/i);
    if (rem) return Math.round(parseFloat(rem[1]) * 16);
    const num = trimmed.match(/^(-?\d+(?:\.\d+)?)$/);
    if (num) return Math.round(parseFloat(num[1]));
    return 0;
}

export function formatSpacingPx(px: number): string {
    return `${Math.round(px)}px`;
}

/**
 * Computes updated CSS spacing properties from a visual edge drag.
 * Padding is clamped >= 0; margin allows negative values (clamped to [-256, 512]).
 */
export function computeSpacingDragUpdate(
    kind: SpacingKind,
    edge: SpacingEdge,
    startPx: number,
    deltaX: number,
    deltaY: number,
    options: { linked?: boolean; gridStep?: number; bypassSnap?: boolean } = {},
): Record<string, string> {
    const rawDelta =
        edge === 'top' ? -deltaY
        : edge === 'bottom' ? deltaY
        : edge === 'left' ? -deltaX
        : deltaX;

    let next = startPx + rawDelta;
    const step = options.bypassSnap ? 1 : (options.gridStep ?? 4);
    if (step > 1) {
        next = Math.round(next / step) * step;
    } else {
        next = Math.round(next);
    }

    if (kind === 'padding') {
        next = Math.max(0, Math.min(512, next));
    } else {
        next = Math.max(-256, Math.min(512, next));
    }

    const formatted = formatSpacingPx(next);
    if (options.linked) {
        return {
            [`${kind}_top`]: formatted,
            [`${kind}_right`]: formatted,
            [`${kind}_bottom`]: formatted,
            [`${kind}_left`]: formatted,
        };
    }
    return { [`${kind}_${edge}`]: formatted };
}
