/**
 * Adjust repeat(N, ...) column or row track count within safe bounds.
 */
export function adjustRepeatTrackCount(
    currentExpr: string,
    delta: number,
    min: number,
    max: number,
    unit = 'minmax(0, 1fr)',
): string {
    const match = currentExpr.trim().match(/^repeat\(\s*(\d+)/i);
    const current = match ? Number(match[1]) : 2;
    const next = Math.max(min, Math.min(max, current + delta));
    return `repeat(${next}, ${unit})`;
}

export function buildGridSpan(span: number | 'auto' | 'full'): string {
    if (span === 'auto') return 'auto';
    if (span === 'full') return '1 / -1';
    const clamped = Math.max(1, Math.min(6, Math.round(span)));
    return `span ${clamped}`;
}
