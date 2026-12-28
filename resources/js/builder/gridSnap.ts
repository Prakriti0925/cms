export const SNAP_PRESETS = [0, 4, 8, 16, 32] as const;
export type SnapPreset = (typeof SNAP_PRESETS)[number];

/**
 * Snap a numeric coordinate to the configured grid size.
 * Returns rounded value unchanged when gridSize <= 0 or bypass (Alt) is true.
 */
export function snapCoordinate(value: number, gridSize: number, bypass = false): number {
    if (!Number.isFinite(value)) return 0;
    if (bypass || !Number.isFinite(gridSize) || gridSize <= 0) {
        return Math.round(value);
    }
    return Math.round(value / gridSize) * gridSize;
}
