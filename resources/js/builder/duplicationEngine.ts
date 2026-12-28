/**
 * Phase 41.7 — Professional Duplicate Blocks Engine.
 * Deep-clones single blocks, multi-selections, groups, and nested containers with fresh UUIDs,
 * strips globally unique HTML IDs, preserves responsive styles & component references,
 * and applies optional grid-snapped X/Y offset.
 */

import type { BlockNode, Breakpoint, StyleState } from './types';

export interface DuplicateOptions {
    offsetX?: number;
    offsetY?: number;
    gridSize?: number;
    breakpoint?: Breakpoint;
    styleState?: StyleState;
}

function deepClone<T>(val: T): T {
    return JSON.parse(JSON.stringify(val));
}

function reassignTreeIds(node: BlockNode, makeId: () => string, idMap: Map<string, string>): BlockNode {
    const newId = makeId();
    idMap.set(node.id, newId);
    const cloned: BlockNode = {
        ...node,
        id: newId,
        data: { ...(node.data ?? {}) },
    };

    // Strip globally unique HTML identifiers to prevent duplicate DOM IDs
    if ('html_id' in cloned.data) delete cloned.data.html_id;
    if ('anchor_id' in cloned.data) delete cloned.data.anchor_id;

    if (Array.isArray(cloned.data.blocks)) {
        cloned.data.blocks = cloned.data.blocks.map((c: BlockNode) => reassignTreeIds(c, makeId, idMap));
    }
    if (Array.isArray(cloned.data.columns)) {
        cloned.data.columns = cloned.data.columns.map((col: any) => ({
            ...col,
            blocks: Array.isArray(col?.blocks)
                ? col.blocks.map((c: BlockNode) => reassignTreeIds(c, makeId, idMap))
                : col?.blocks,
        }));
    }
    if (Array.isArray(cloned.data.tabs)) {
        cloned.data.tabs = cloned.data.tabs.map((t: any) => ({
            ...t,
            blocks: Array.isArray(t?.blocks)
                ? t.blocks.map((c: BlockNode) => reassignTreeIds(c, makeId, idMap))
                : t?.blocks,
        }));
    }
    if (Array.isArray(cloned.data.items)) {
        cloned.data.items = cloned.data.items.map((it: any) => ({
            ...it,
            blocks: Array.isArray(it?.blocks)
                ? it.blocks.map((c: BlockNode) => reassignTreeIds(c, makeId, idMap))
                : it?.blocks,
        }));
    }
    if (Array.isArray(cloned.data.slides)) {
        cloned.data.slides = cloned.data.slides.map((sl: any) => ({
            ...sl,
            blocks: Array.isArray(sl?.blocks)
                ? sl.blocks.map((c: BlockNode) => reassignTreeIds(c, makeId, idMap))
                : sl?.blocks,
        }));
    }
    return cloned;
}

/**
 * Clone a single block (and any nested children) with fresh UUIDs and optional grid-snapped offset.
 */
export function cloneBlockWithNewIds(
    block: BlockNode,
    makeId: () => string,
    options: DuplicateOptions = {},
): { block: BlockNode; idMap: Map<string, string> } {
    const idMap = new Map<string, string>();
    const cloned = reassignTreeIds(deepClone(block), makeId, idMap);

    const ox = options.offsetX ?? 0;
    const oy = options.offsetY ?? 0;
    if (ox !== 0 || oy !== 0) {
        const bp = options.breakpoint ?? 'base';
        const st = options.styleState ?? 'normal';
        const gridSize = options.gridSize ?? 0;
        const style = (cloned.data?.style && typeof cloned.data.style === 'object' ? { ...cloned.data.style } : {}) as Record<string, any>;
        const bpObj = style[bp] && typeof style[bp] === 'object' ? { ...style[bp] } : {};
        const stObj = bpObj[st] && typeof bpObj[st] === 'object' ? { ...bpObj[st] } : {};
        if (!stObj.position || stObj.position === 'static') stObj.position = 'relative';
        const curLeft = Number.parseFloat(String(stObj.left ?? '0')) || 0;
        const curTop = Number.parseFloat(String(stObj.top ?? '0')) || 0;
        const nextLeft = gridSize > 0 ? Math.round((curLeft + ox) / gridSize) * gridSize : Math.round(curLeft + ox);
        const nextTop = gridSize > 0 ? Math.round((curTop + oy) / gridSize) * gridSize : Math.round(curTop + oy);
        stObj.left = `${nextLeft}px`;
        stObj.top = `${nextTop}px`;
        bpObj[st] = stObj;
        style[bp] = bpObj;
        cloned.data.style = style;
    }

    return { block: cloned, idMap };
}

/**
 * Duplicate one or more blocks in a tree immediately after each original block.
 */
export function duplicateBlocksInTree(
    blocks: readonly BlockNode[],
    ids: readonly string[],
    makeId: () => string,
    options: DuplicateOptions = {},
): { blocks: BlockNode[]; newIds: string[]; idMap: Map<string, string>; changed: boolean } {
    if (ids.length === 0) {
        return { blocks: deepClone([...blocks]), newIds: [], idMap: new Map(), changed: false };
    }
    const idSet = new Set(ids);
    const cloned = deepClone([...blocks]);
    const newIds: string[] = [];
    const totalMap = new Map<string, string>();

    function walk(list: BlockNode[]): void {
        for (let i = 0; i < list.length; i++) {
            const blk = list[i];
            if (idSet.has(blk.id)) {
                const { block: dup, idMap } = cloneBlockWithNewIds(blk, makeId, options);
                for (const [k, v] of idMap.entries()) totalMap.set(k, v);
                newIds.push(dup.id);
                list.splice(i + 1, 0, dup);
                i++; // skip newly inserted duplicate
                continue;
            }
            if (Array.isArray(blk.data?.blocks)) walk(blk.data.blocks);
            if (Array.isArray(blk.data?.columns)) {
                for (const col of blk.data.columns) {
                    if (Array.isArray(col?.blocks)) walk(col.blocks);
                }
            }
        }
    }

    walk(cloned);
    return { blocks: cloned, newIds, idMap: totalMap, changed: newIds.length > 0 };
}
