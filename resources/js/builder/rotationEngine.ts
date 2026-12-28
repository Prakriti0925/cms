/**
 * Phase 41.1 — Professional Canvas Rotation Engine.
 * Pure geometry, angular snapping, keyboard nudging, and non-destructive CSS transform merging.
 */

export const ROTATION_SNAP_ANGLES = [0, 15, 30, 45, 90, 180, 270, 360] as const;

export const TRANSFORM_ORIGIN_PRESETS = [
    { value: 'center', label: 'Center' },
    { value: 'top left', label: 'Top Left' },
    { value: 'top center', label: 'Top' },
    { value: 'top right', label: 'Top Right' },
    { value: 'center left', label: 'Left' },
    { value: 'center right', label: 'Right' },
    { value: 'bottom left', label: 'Bottom Left' },
    { value: 'bottom center', label: 'Bottom' },
    { value: 'bottom right', label: 'Bottom Right' },
] as const;

export interface RotationSnapOptions {
    enabled?: boolean;
    shiftKey?: boolean;
    altKey?: boolean;
    threshold?: number;
    step?: number;
    snapAngles?: readonly number[];
}

export interface RotationSnapResult {
    angle: number;
    snapped: boolean;
}

/**
 * Round an angle to 1 decimal place (or integer if whole) and clamp to [-360, 360].
 */
export function normalizeAngle(deg: number): number {
    if (!Number.isFinite(deg)) return 0;
    let wrapped = deg % 360;
    if (deg === 360) wrapped = 360;
    else if (deg === -360) wrapped = -360;
    const rounded = Math.round(wrapped * 10) / 10;
    return Object.is(rounded, -0) ? 0 : rounded;
}

/**
 * Apply angular snapping:
 * - Alt bypasses all snapping.
 * - Shift snaps to `step` increments (default 15°).
 * - When `enabled` is true, snaps to `ROTATION_SNAP_ANGLES` (and negative equivalents) within `threshold` (default 4°).
 */
export function snapAngle(deg: number, options: RotationSnapOptions = {}): RotationSnapResult {
    const {
        enabled = true,
        shiftKey = false,
        altKey = false,
        threshold = 4,
        step = 15,
        snapAngles = ROTATION_SNAP_ANGLES,
    } = options;

    if (altKey) {
        return { angle: Math.round(deg), snapped: false };
    }

    if (shiftKey) {
        const snapped = Math.round(deg / step) * step;
        return { angle: Object.is(snapped, -0) ? 0 : snapped, snapped: true };
    }

    if (enabled) {
        for (const target of snapAngles) {
            if (Math.abs(deg - target) <= threshold) {
                return { angle: target, snapped: true };
            }
            if (target > 0 && Math.abs(deg + target) <= threshold) {
                return { angle: -target, snapped: true };
            }
        }
    }

    return { angle: Math.round(deg), snapped: false };
}

/**
 * Compute pointer angle in degrees around (centerX, centerY),
 * where 12 o'clock (top) is 0° and clockwise is positive.
 */
export function computePointerAngle(
    centerX: number,
    centerY: number,
    pointerX: number,
    pointerY: number,
): number {
    const rad = Math.atan2(pointerY - centerY, pointerX - centerX);
    const deg = (rad * 180) / Math.PI + 90;
    return ((deg % 360) + 360) % 360;
}

/**
 * Compute new rotation angle from pointer drag delta without 0°/360° wrap jumps.
 */
export function computeRotationDelta(
    startPointerAngle: number,
    currentPointerAngle: number,
    initialRotation: number,
): number {
    let delta = currentPointerAngle - startPointerAngle;
    if (delta > 180) delta -= 360;
    if (delta < -180) delta += 360;
    return normalizeAngle(initialRotation + delta);
}

/**
 * Extract numeric rotation in degrees from a CSS transform string.
 */
export function extractRotationFromTransform(transform?: string): number {
    if (!transform || typeof transform !== 'string') return 0;
    const match = transform.match(/rotate\(\s*(-?[0-9.]+)deg\s*\)/i);
    if (!match) return 0;
    const val = Number(match[1]);
    return Number.isFinite(val) ? val : 0;
}

/**
 * Non-destructively update `rotate(Xdeg)` inside an existing CSS `transform` string.
 * Preserves `translate`, `translateX`, `translateY`, `scale`, etc.
 * Removes `rotate(...)` when `angleDeg === 0`.
 */
export function mergeRotationIntoTransform(existingTransform: string | undefined, angleDeg: number): string {
    const clean = (existingTransform ?? '').trim();
    const withoutRotate = clean
        .replace(/\brotate\(\s*-?[0-9.]+deg\s*\)/gi, '')
        .replace(/\s+/g, ' ')
        .trim();

    const normalized = normalizeAngle(angleDeg);
    if (normalized === 0) {
        return withoutRotate;
    }

    const rotateToken = `rotate(${normalized}deg)`;
    return withoutRotate ? `${withoutRotate} ${rotateToken}` : rotateToken;
}

/**
 * Nudge rotation via keyboard:
 * - ArrowLeft: -1° (or -15° with Shift)
 * - ArrowRight: +1° (or +15° with Shift)
 */
export function nudgeRotation(currentDeg: number, direction: 'left' | 'right', shiftKey = false): number {
    const step = shiftKey ? 15 : 1;
    const delta = direction === 'right' ? step : -step;
    return normalizeAngle(currentDeg + delta);
}
