/**
 * Phase 41.6 — Professional Group & Ungroup Engine.
 * Preserves child UUIDs, styles, responsive overrides, ordering, and nested containers
 * while preventing circular nesting and duplicate UUIDs.
 */

import type { BlockNode } from './types';

function cloneTree(blocks: readonly BlockNode[]): BlockNode[] {
    return JSON.parse(JSON.stringify(blocks));
}

export function collectAllIds(blocks: readonly BlockNode[]): string[] {
    const out: string[] = [];
    function walk(list: readonly BlockNode[]): void {
        for (const b of list) {
            out.push(b.id);
            const data = b.data ?? {};
            if (Array.isArray(data.blocks)) walk(data.blocks);
            if (Array.isArray(data.columns)) {
                for (const c of data.columns) if (Array.isArray(c?.blocks)) walk(c.blocks);
            }
        }
    }
    walk(blocks);
    return out;
}

export function hasDuplicateIds(blocks: readonly BlockNode[]): boolean {
    const ids = collectAllIds(blocks);
    return new Set(ids).size !== ids.length;
}

/**
 * Group 2+ sibling blocks into a `div_block` group at the first selected block's position,
 * preserving all child UUIDs, styles, responsive overrides, and relative order.
 */
export function groupBlocksInTree(
    blocks: readonly BlockNode[],
    ids: readonly string[],
    groupId: string,
    label = 'Group',
): { blocks: BlockNode[]; changed: boolean; groupId: string | null } {
    const uniqueIds = Array.from(new Set(ids));
    if (uniqueIds.length < 2) return { blocks: cloneTree(blocks), changed: false, groupId: null };
    const existingIds = new Set(collectAllIds(blocks));
    if (existingIds.has(groupId)) return { blocks: cloneTree(blocks), changed: false, groupId: null };

    const idSet = new Set(uniqueIds);
    const cloned = cloneTree(blocks);
    let grouped = false;

    function tryGroupList(list: BlockNode[]): boolean {
        const indices: number[] = [];
        for (let i = 0; i < list.length; i++) {
            if (idSet.has(list[i].id)) indices.push(i);
        }
        if (indices.length >= 2) {
            const firstIdx = indices[0];
            const children: BlockNode[] = [];
            for (let i = list.length - 1; i >= 0; i--) {
                if (idSet.has(list[i].id)) {
                    children.unshift(list.splice(i, 1)[0]);
                }
            }
            const groupNode: BlockNode = {
                id: groupId,
                type: 'div_block',
                schema_version: 1,
                data: {
                    _label: label,
                    _is_group: true,
                    blocks: children,
                    style: {},
                },
            };
            list.splice(firstIdx, 0, groupNode);
            return true;
        }
        for (const blk of list) {
            if (Array.isArray(blk.data?.blocks) && tryGroupList(blk.data.blocks)) return true;
            if (Array.isArray(blk.data?.columns)) {
                for (const col of blk.data.columns) {
                    if (Array.isArray(col?.blocks) && tryGroupList(col.blocks)) return true;
                }
            }
        }
        return false;
    }

    grouped = tryGroupList(cloned);
    return { blocks: cloned, changed: grouped, groupId: grouped ? groupId : null };
}

/**
 * Ungroup a group container, restoring all children in exact order at the group's position.
 */
export function ungroupBlockInTree(
    blocks: readonly BlockNode[],
    groupId: string,
): { blocks: BlockNode[]; changed: boolean; childIds: string[] } {
    const cloned = cloneTree(blocks);
    let childIds: string[] = [];

    function tryUngroupList(list: BlockNode[]): boolean {
        for (let i = 0; i < list.length; i++) {
            const blk = list[i];
            if (blk.id === groupId && Array.isArray(blk.data?.blocks) && blk.data.blocks.length > 0) {
                const children = blk.data.blocks as BlockNode[];
                childIds = children.map((c) => c.id);
                list.splice(i, 1, ...children);
                return true;
            }
            if (Array.isArray(blk.data?.blocks) && tryUngroupList(blk.data.blocks)) return true;
            if (Array.isArray(blk.data?.columns)) {
                for (const col of blk.data.columns) {
                    if (Array.isArray(col?.blocks) && tryUngroupList(col.blocks)) return true;
                }
            }
        }
        return false;
    }

    const changed = tryUngroupList(cloned);
    return { blocks: cloned, changed, childIds };
}

/**
 * Update group properties (`_label`, `_locked`, `style`) without mutating child UUIDs.
 */
export function updateGroupInTree(
    blocks: readonly BlockNode[],
    groupId: string,
    changes: Record<string, any>,
): { blocks: BlockNode[]; changed: boolean } {
    const cloned = cloneTree(blocks);
    let changed = false;

    function walk(list: BlockNode[]): void {
        for (const blk of list) {
            if (blk.id === groupId) {
                blk.data = { ...(blk.data ?? {}), ...changes };
                changed = true;
                return;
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
    return { blocks: cloned, changed };
}
