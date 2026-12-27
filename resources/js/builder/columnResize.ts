export interface ColumnSplitResult {
    leftPct: number;
    rightPct: number;
}

/**
 * Compute clamped adjacent column percentages preserving combined width.
 */
export function computeAdjacentColumnSplit(
    leftStartPct: number,
    rightStartPct: number,
    deltaPct: number,
    minPct = 15,
): ColumnSplitResult {
    const total = Math.max(minPct * 2, Math.min(100, leftStartPct + rightStartPct));
    const maxLeft = total - minPct;
    const clampedLeft = Math.round(Math.min(maxLeft, Math.max(minPct, leftStartPct + deltaPct)));
    const clampedRight = Math.round(total - clampedLeft);
    return { leftPct: clampedLeft, rightPct: clampedRight };
}
