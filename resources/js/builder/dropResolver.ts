import type { BlockNode } from './types';
import { findBlockById, findBlockLocation, removeBlockById } from './tree.ts';

export type DropZone = 'before' | 'after' | 'inside' | 'left' | 'right';

export const CONTAINER_BLOCK_TYPES = new Set([
    'div_block',
    'flexbox',
    'grid',
    'columns',
    'section',
]);

export interface DropValidationResult {
    allowed: boolean;
    reason?: string;
}

export function isDescendantBlock(blocks: BlockNode[], ancestorId: string, candidateId: string): boolean {
    const ancestor = findBlockById(blocks, ancestorId);
    if (!ancestor) return false;
    return findBlockById(getChildren(ancestor), candidateId) !== null;
}

function getChildren(blk: BlockNode): BlockNode[] {
    const out: BlockNode[] = [];
    if (Array.isArray(blk.data?.blocks)) {
        out.push(...(blk.data.blocks as BlockNode[]));
    }
    if (Array.isArray(blk.data?.columns)) {
        for (const col of blk.data.columns as Array<{ blocks?: BlockNode[] }>) {
            if (Array.isArray(col?.blocks)) out.push(...col.blocks);
        }
    }
    return out;
}

/**
 * Centralized drop-target validator: prevents self-drops, circular nesting,
 * and dropping `inside` non-container blocks.
 */
export function canDropBlock(
    blocks: BlockNode[],
    draggedId: string,
    targetId: string,
    zone: DropZone,
): DropValidationResult {
    if (!draggedId || !targetId) {
        return { allowed: false, reason: 'Missing source or target block ID.' };
    }
    if (draggedId === targetId) {
        return { allowed: false, reason: 'Cannot drop a block onto itself.' };
    }
    const source = findBlockById(blocks, draggedId);
    const target = findBlockById(blocks, targetId);
    if (!source || !target) {
        return { allowed: false, reason: 'Source or target block not found.' };
    }
    if (isDescendantBlock(blocks, draggedId, targetId)) {
        return { allowed: false, reason: 'Cannot nest a container inside one of its own descendants.' };
    }
    if (zone === 'inside' && !CONTAINER_BLOCK_TYPES.has(target.type)) {
        return { allowed: false, reason: `Block type "${target.type}" does not accept nested children.` };
    }

    return { allowed: true };
}

/**
 * Transform a 1-column target + dragged block into a 2-column responsive Flexbox row
 * in one atomic tree operation, preserving both original block UUIDs, content, styles,
 * and linked component references.
 */
export function transformSideBySide(
    blocks: BlockNode[],
    draggedId: string,
    targetId: string,
    side: 'left' | 'right',
    makeUuid: () => string,
): BlockNode[] | null {
    const check = canDropBlock(blocks, draggedId, targetId, side);
    if (!check.allowed) return null;

    const cloned: BlockNode[] = JSON.parse(JSON.stringify(blocks));
    const draggedNode = findBlockById(cloned, draggedId);
    if (!draggedNode) return null;
    const draggedCopy: BlockNode = JSON.parse(JSON.stringify(draggedNode));

    if (!removeBlockById(cloned, draggedId)) return null;

    const targetLoc = findBlockLocation(cloned, targetId);
    if (!targetLoc) return null;

    const targetNode = targetLoc.list[targetLoc.index];
    const pair = side === 'left' ? [draggedCopy, targetNode] : [targetNode, draggedCopy];

    const rowContainer: BlockNode = {
        id: makeUuid(),
        type: 'flexbox',
        schema_version: 1,
        data: {
            direction: 'row',
            wrap: 'wrap',
            justify: 'flex-start',
            align: 'stretch',
            gap: '1.5rem',
            blocks: pair,
            style: {
                base: { normal: { display: 'flex', flex_direction: 'row', flex_wrap: 'wrap', gap: '24px' } },
                mobile: { normal: { flex_direction: 'column' } },
            },
        },
    };

    targetLoc.list.splice(targetLoc.index, 1, rowContainer);
    return cloned;
}

export interface GridCellTarget {
    col: number;
    row: number;
}

/**
 * Resolve 1-indexed CSS Grid (col, row) coordinates from pointer position inside a grid rect.
 */
export function resolveGridCellFromPoint(
    clientX: number,
    clientY: number,
    rect: { left: number; top: number; width: number; height: number },
    colCount: number,
    rowCount = 1,
): GridCellTarget {
    const cols = Math.max(1, Math.min(6, Math.round(colCount)));
    const rows = Math.max(1, Math.min(12, Math.round(rowCount)));
    const relX = Math.max(0, Math.min(0.9999, (clientX - rect.left) / Math.max(1, rect.width)));
    const relY = Math.max(0, Math.min(0.9999, (clientY - rect.top) / Math.max(1, rect.height)));
    return {
        col: Math.floor(relX * cols) + 1,
        row: Math.floor(relY * rows) + 1,
    };
}

/**
 * Atomically move a block into a Grid container at explicit (col, row) placement,
 * preserving its UUID, content, styles, and component links.
 */
export function placeBlockInGridCell(
    blocks: BlockNode[],
    draggedId: string,
    gridId: string,
    col: number,
    row: number,
    bp: 'base' | 'tablet' | 'mobile' = 'base',
    st: 'normal' | 'hover' | 'focus' | 'focus-visible' | 'active' = 'normal',
): BlockNode[] | null {
    const check = canDropBlock(blocks, draggedId, gridId, 'inside');
    if (!check.allowed) return null;

    const cloned: BlockNode[] = JSON.parse(JSON.stringify(blocks));
    const draggedNode = findBlockById(cloned, draggedId);
    if (!draggedNode) return null;
    const movedCopy: BlockNode = JSON.parse(JSON.stringify(draggedNode));

    if (!removeBlockById(cloned, draggedId)) return null;

    const gridNode = findBlockById(cloned, gridId);
    if (!gridNode) return null;

    const style = (movedCopy.data?.style && typeof movedCopy.data.style === 'object' ? { ...movedCopy.data.style } : {}) as Record<string, any>;
    const bpObj = style[bp] && typeof style[bp] === 'object' ? { ...style[bp] } : {};
    const stObj = bpObj[st] && typeof bpObj[st] === 'object' ? { ...bpObj[st] } : {};
    stObj.grid_column = String(Math.max(1, Math.min(6, Math.round(col))));
    stObj.grid_row = String(Math.max(1, Math.min(12, Math.round(row))));
    bpObj[st] = stObj;
    style[bp] = bpObj;
    movedCopy.data = { ...(movedCopy.data ?? {}), style };

    if (!Array.isArray(gridNode.data.blocks)) {
        gridNode.data.blocks = [];
    }
    (gridNode.data.blocks as BlockNode[]).push(movedCopy);
    return cloned;
}
