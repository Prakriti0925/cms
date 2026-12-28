/**
 * Phase 41.2 — Multi-Selection Group Rotation Engine.
 * Pure geometry for rotating multiple blocks around a shared group center
 * while preserving relative positions, individual dimensions, and UUIDs.
 */

import { normalizeAngle } from './rotationEngine.ts';

export interface GroupBlockRect {
    id: string;
    left: number;
    top: number;
    width: number;
    height: number;
    rotation?: number;
}

export interface GroupBounds {
    left: number;
    top: number;
    right: number;
    bottom: number;
    width: number;
    height: number;
    centerX: number;
    centerY: number;
}

export interface GroupRotationUpdate {
    id: string;
    dx: number;
    dy: number;
    nextLeft: number;
    nextTop: number;
    nextRotation: number;
}

/**
 * Compute the enclosing bounding box and shared center for a set of block rects.
 */
export function computeGroupBounds(rects: readonly GroupBlockRect[]): GroupBounds {
    if (rects.length === 0) {
        return { left: 0, top: 0, right: 0, bottom: 0, width: 0, height: 0, centerX: 0, centerY: 0 };
    }
    let minL = Infinity;
    let minT = Infinity;
    let maxR = -Infinity;
    let maxB = -Infinity;
    for (const r of rects) {
        minL = Math.min(minL, r.left);
        minT = Math.min(minT, r.top);
        maxR = Math.max(maxR, r.left + r.width);
        maxB = Math.max(maxB, r.top + r.height);
    }
    const width = maxR - minL;
    const height = maxB - minT;
    return {
        left: minL,
        top: minT,
        right: maxR,
        bottom: maxB,
        width,
        height,
        centerX: minL + width / 2,
        centerY: minT + height / 2,
    };
}

/**
 * Rotate point (px, py) around (cx, cy) by `deltaDeg` degrees clockwise.
 */
export function rotatePointAroundCenter(
    px: number,
    py: number,
    cx: number,
    cy: number,
    deltaDeg: number,
): { x: number; y: number } {
    const rad = (deltaDeg * Math.PI) / 180;
    const cos = Math.cos(rad);
    const sin = Math.sin(rad);
    const rx = px - cx;
    const ry = py - cy;
    return {
        x: cx + rx * cos - ry * sin,
        y: cy + rx * sin + ry * cos,
    };
}

/**
 * Compute per-block position and rotation updates for rotating a group by `deltaDeg`
 * around `center` (defaults to the group's bounding-box center).
 */
export function computeGroupRotationUpdates(
    items: readonly GroupBlockRect[],
    deltaDeg: number,
    center?: { x: number; y: number },
): GroupRotationUpdate[] {
    if (items.length === 0) return [];
    const bounds = computeGroupBounds(items);
    const cx = center ? center.x : bounds.centerX;
    const cy = center ? center.y : bounds.centerY;

    return items.map((item) => {
        const itemCx = item.left + item.width / 2;
        const itemCy = item.top + item.height / 2;
        const rotatedCenter = rotatePointAroundCenter(itemCx, itemCy, cx, cy, deltaDeg);
        const nextLeft = Math.round((rotatedCenter.x - item.width / 2) * 10) / 10;
        const nextTop = Math.round((rotatedCenter.y - item.height / 2) * 10) / 10;
        const dx = Math.round((nextLeft - item.left) * 10) / 10;
        const dy = Math.round((nextTop - item.top) * 10) / 10;
        const nextRotation = normalizeAngle((item.rotation ?? 0) + deltaDeg);

        return {
            id: item.id,
            dx,
            dy,
            nextLeft,
            nextTop,
            nextRotation,
        };
    });
}
