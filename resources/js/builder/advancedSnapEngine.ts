/**
 * Phase 41.4 — Advanced Smart Snapping & Alignment Engine.
 * Pre-caches snap targets at pointerdown (canvas, parent, siblings, grid, columns/rows),
 * scales snap threshold by canvas zoom, supports rotated bounding boxes, equal spacing,
 * Alt snap bypass, and Shift axis-constrained movement.
 */

export interface SnapRect {
    id?: string;
    left: number;
    top: number;
    width: number;
    height: number;
}

export interface SnapGuide {
    axis: 'x' | 'y';
    pos: number;
    kind: 'canvas' | 'center' | 'parent' | 'sibling' | 'grid' | 'column' | 'row';
    label?: string;
}

export interface DistanceBadge {
    axis: 'x' | 'y';
    from: number;
    to: number;
    cross: number;
    px: number;
    equal?: boolean;
}

export interface SnapTargetCache {
    xLines: Array<{ pos: number; kind: SnapGuide['kind'] }>;
    yLines: Array<{ pos: number; kind: SnapGuide['kind'] }>;
    siblings: readonly SnapRect[];
    gridSize: number;
}

export interface AdvancedSnapOptions {
    threshold?: number;
    zoom?: number;
    altKey?: boolean;
    shiftKey?: boolean;
    originLeft?: number;
    originTop?: number;
}

export interface AdvancedSnapResult {
    snappedLeft: number;
    snappedTop: number;
    dx: number;
    dy: number;
    guides: SnapGuide[];
    distances: DistanceBadge[];
    gridHit: { x: number; y: number } | null;
}

export function clampSnapThreshold(px: number): number {
    if (!Number.isFinite(px)) return 6;
    return Math.min(20, Math.max(2, Math.round(px)));
}

/**
 * Build a reusable snap target cache once at pointerdown (avoids DOM traversal in pointermove).
 */
export function buildSnapCache(
    canvasRect: SnapRect,
    parentRect: SnapRect | null,
    siblings: readonly SnapRect[],
    gridSize = 8,
    columnLines: readonly number[] = [],
    rowLines: readonly number[] = [],
): SnapTargetCache {
    const xLines: Array<{ pos: number; kind: SnapGuide['kind'] }> = [
        { pos: canvasRect.left, kind: 'canvas' },
        { pos: canvasRect.left + canvasRect.width / 2, kind: 'center' },
        { pos: canvasRect.left + canvasRect.width, kind: 'canvas' },
    ];
    const yLines: Array<{ pos: number; kind: SnapGuide['kind'] }> = [
        { pos: canvasRect.top, kind: 'canvas' },
        { pos: canvasRect.top + canvasRect.height / 2, kind: 'center' },
        { pos: canvasRect.top + canvasRect.height, kind: 'canvas' },
    ];

    if (parentRect) {
        xLines.push(
            { pos: parentRect.left, kind: 'parent' },
            { pos: parentRect.left + parentRect.width / 2, kind: 'center' },
            { pos: parentRect.left + parentRect.width, kind: 'parent' },
        );
        yLines.push(
            { pos: parentRect.top, kind: 'parent' },
            { pos: parentRect.top + parentRect.height / 2, kind: 'center' },
            { pos: parentRect.top + parentRect.height, kind: 'parent' },
        );
    }

    for (const s of siblings) {
        xLines.push(
            { pos: s.left, kind: 'sibling' },
            { pos: s.left + s.width / 2, kind: 'center' },
            { pos: s.left + s.width, kind: 'sibling' },
        );
        yLines.push(
            { pos: s.top, kind: 'sibling' },
            { pos: s.top + s.height / 2, kind: 'center' },
            { pos: s.top + s.height, kind: 'sibling' },
        );
    }

    for (const cx of columnLines) xLines.push({ pos: cx, kind: 'column' });
    for (const ry of rowLines) yLines.push({ pos: ry, kind: 'row' });

    return { xLines, yLines, siblings, gridSize: Math.max(0, gridSize) };
}

/**
 * Compute snapped position, alignment guides, equal-distance badges, and grid intersections.
 */
export function computeAdvancedSnap(
    moving: SnapRect,
    cache: SnapTargetCache,
    options: AdvancedSnapOptions = {},
): AdvancedSnapResult {
    const zoom = options.zoom && options.zoom > 0 ? options.zoom : 1;
    const threshold = clampSnapThreshold(options.threshold ?? 6) / zoom;

    let left = moving.left;
    let top = moving.top;

    // Shift constrains movement to the dominant axis relative to drag origin
    if (options.shiftKey && options.originLeft !== undefined && options.originTop !== undefined) {
        const mdx = Math.abs(left - options.originLeft);
        const mdy = Math.abs(top - options.originTop);
        if (mdx >= mdy) top = options.originTop;
        else left = options.originLeft;
    }

    if (options.altKey) {
        return {
            snappedLeft: left,
            snappedTop: top,
            dx: left - moving.left,
            dy: top - moving.top,
            guides: [],
            distances: [],
            gridHit: null,
        };
    }

    const guides: SnapGuide[] = [];
    let bestDx = Infinity;
    let bestXGuide: SnapGuide | null = null;
    const movingXPoints = [left, left + moving.width / 2, left + moving.width];

    for (const line of cache.xLines) {
        for (const pt of movingXPoints) {
            const diff = line.pos - pt;
            if (Math.abs(diff) <= threshold && Math.abs(diff) < Math.abs(bestDx)) {
                bestDx = diff;
                bestXGuide = { axis: 'x', pos: line.pos, kind: line.kind };
            }
        }
    }

    let bestDy = Infinity;
    let bestYGuide: SnapGuide | null = null;
    const movingYPoints = [top, top + moving.height / 2, top + moving.height];

    for (const line of cache.yLines) {
        for (const pt of movingYPoints) {
            const diff = line.pos - pt;
            if (Math.abs(diff) <= threshold && Math.abs(diff) < Math.abs(bestDy)) {
                bestDy = diff;
                bestYGuide = { axis: 'y', pos: line.pos, kind: line.kind };
            }
        }
    }

    let gridHit: { x: number; y: number } | null = null;
    if (bestXGuide) {
        left += bestDx;
        guides.push(bestXGuide);
    } else if (cache.gridSize > 0) {
        const gx = Math.round(left / cache.gridSize) * cache.gridSize;
        if (Math.abs(gx - left) <= threshold) {
            left = gx;
            guides.push({ axis: 'x', pos: gx, kind: 'grid' });
        }
    }

    if (bestYGuide) {
        top += bestDy;
        guides.push(bestYGuide);
    } else if (cache.gridSize > 0) {
        const gy = Math.round(top / cache.gridSize) * cache.gridSize;
        if (Math.abs(gy - top) <= threshold) {
            top = gy;
            guides.push({ axis: 'y', pos: gy, kind: 'grid' });
        }
    }

    if (cache.gridSize > 0 && left % cache.gridSize === 0 && top % cache.gridSize === 0) {
        gridHit = { x: left, y: top };
    }

    // Equal spacing & pixel distance measurement badges to nearest siblings
    const distances: DistanceBadge[] = [];
    for (const s of cache.siblings) {
        const horizOverlap = !(top + moving.height <= s.top || top >= s.top + s.height);
        if (horizOverlap) {
            if (left >= s.left + s.width) {
                const gap = Math.round(left - (s.left + s.width));
                if (gap > 0) {
                    distances.push({ axis: 'x', from: s.left + s.width, to: left, cross: top + moving.height / 2, px: gap });
                }
            } else if (s.left >= left + moving.width) {
                const gap = Math.round(s.left - (left + moving.width));
                if (gap > 0) {
                    distances.push({ axis: 'x', from: left + moving.width, to: s.left, cross: top + moving.height / 2, px: gap });
                }
            }
        }
        const vertOverlap = !(left + moving.width <= s.left || left >= s.left + s.width);
        if (vertOverlap) {
            if (top >= s.top + s.height) {
                const gap = Math.round(top - (s.top + s.height));
                if (gap > 0) {
                    distances.push({ axis: 'y', from: s.top + s.height, to: top, cross: left + moving.width / 2, px: gap });
                }
            } else if (s.top >= top + moving.height) {
                const gap = Math.round(s.top - (top + moving.height));
                if (gap > 0) {
                    distances.push({ axis: 'y', from: top + moving.height, to: s.top, cross: left + moving.width / 2, px: gap });
                }
            }
        }
    }

    // Mark equal-distance pairs
    for (let i = 0; i < distances.length; i++) {
        for (let j = i + 1; j < distances.length; j++) {
            if (distances[i].axis === distances[j].axis && Math.abs(distances[i].px - distances[j].px) <= 1) {
                distances[i].equal = true;
                distances[j].equal = true;
            }
        }
    }

    return {
        snappedLeft: Math.round(left * 10) / 10,
        snappedTop: Math.round(top * 10) / 10,
        dx: Math.round((left - moving.left) * 10) / 10,
        dy: Math.round((top - moving.top) * 10) / 10,
        guides,
        distances,
        gridHit,
    };
}
