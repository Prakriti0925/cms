export interface BlockGeometry {
    id: string;
    left: number;
    top: number;
    width: number;
    height: number;
}

export interface DistributionPlan {
    gapPx: number;
    orderedIds: string[];
}

/**
 * Compute pixel-accurate equal spacing gap from actual rendered bounding boxes
 * across uneven-sized blocks.
 */
export function computeEqualDistributionGaps(
    items: BlockGeometry[],
    axis: 'horizontal' | 'vertical',
    minGap = 8,
): DistributionPlan {
    if (items.length < 2) {
        return { gapPx: minGap, orderedIds: items.map((i) => i.id) };
    }

    const sorted = [...items].sort((a, b) => (axis === 'horizontal' ? a.left - b.left : a.top - b.top));
    const first = sorted[0];
    const last = sorted[sorted.length - 1];

    const span = axis === 'horizontal'
        ? (last.left + last.width) - first.left
        : (last.top + last.height) - first.top;

    const totalSize = sorted.reduce((sum, item) => sum + (axis === 'horizontal' ? item.width : item.height), 0);
    const rawGap = (span - totalSize) / (sorted.length - 1);
    const gapPx = Math.max(minGap, Math.round(rawGap));

    return {
        gapPx,
        orderedIds: sorted.map((i) => i.id),
    };
}

/**
 * Measure exact rendered gaps between consecutive bounding boxes along an axis.
 */
export function measureActualGaps(
    rects: Array<{ left: number; top: number; width: number; height: number }>,
    axis: 'horizontal' | 'vertical',
): number[] {
    if (rects.length < 2) return [];
    const sorted = [...rects].sort((a, b) => (axis === 'horizontal' ? a.left - b.left : a.top - b.top));
    const gaps: number[] = [];
    for (let i = 0; i < sorted.length - 1; i++) {
        const cur = sorted[i];
        const nxt = sorted[i + 1];
        gaps.push(axis === 'horizontal' ? nxt.left - (cur.left + cur.width) : nxt.top - (cur.top + cur.height));
    }
    return gaps;
}
