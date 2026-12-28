/**
 * Phase 41.5 — Professional Layer Lock & Unlock Engine.
 * Supports individual, batch, and optional recursive container locking,
 * while preserving visibility and Outline Tree selectability.
 */

import type { BlockNode } from './types';

export function isBlockLocked(block: BlockNode | null | undefined): boolean {
    if (!block) return false;
    return Boolean(block.data?._locked) || Boolean(block.locks?.move);
}

function getChildLists(block: BlockNode): BlockNode[][] {
    const lists: BlockNode[][] = [];
    const data = block.data ?? {};
    if (Array.isArray(data.blocks)) lists.push(data.blocks);
    if (Array.isArray(data.columns)) {
        for (const col of data.columns) {
            if (Array.isArray(col?.blocks)) lists.push(col.blocks);
        }
    }
    if (Array.isArray(data.tabs)) {
        for (const t of data.tabs) {
            if (Array.isArray(t?.blocks)) lists.push(t.blocks);
        }
    }
    if (Array.isArray(data.items)) {
        for (const it of data.items) {
            if (Array.isArray(it?.blocks)) lists.push(it.blocks);
        }
    }
    if (Array.isArray(data.slides)) {
        for (const sl of data.slides) {
            if (Array.isArray(sl?.blocks)) lists.push(sl.blocks);
        }
    }
    return lists;
}

function applyLockRecursive(block: BlockNode, locked: boolean): boolean {
    let changed = false;
    const prev = Boolean(block.data?._locked);
    if (prev !== locked) {
        block.data = { ...(block.data ?? {}), _locked: locked };
        changed = true;
    }
    for (const list of getChildLists(block)) {
        for (const child of list) {
            if (applyLockRecursive(child, locked)) changed = true;
        }
    }
    return changed;
}

/**
 * Set lock state on target block IDs (optionally recursively for containers).
 * Mutates a cloned tree or in-place tree and returns whether any block changed.
 */
export function setBlocksLockState(
    blocks: BlockNode[],
    ids: readonly string[],
    locked: boolean,
    recursive = false,
): boolean {
    if (ids.length === 0) return false;
    const idSet = new Set(ids);
    let changed = false;

    function walk(list: BlockNode[]): void {
        for (const blk of list) {
            if (idSet.has(blk.id)) {
                if (recursive) {
                    if (applyLockRecursive(blk, locked)) changed = true;
                } else {
                    const prev = Boolean(blk.data?._locked);
                    if (prev !== locked) {
                        blk.data = { ...(blk.data ?? {}), _locked: locked };
                        changed = true;
                    }
                }
            }
            for (const sub of getChildLists(blk)) {
                walk(sub);
            }
        }
    }

    walk(blocks);
    return changed;
}

/**
 * Filter out locked block IDs before applying multi-selection canvas transforms.
 */
export function filterUnlockedIds(blocks: readonly BlockNode[], ids: readonly string[]): string[] {
    const lockedSet = new Set<string>();
    function walk(list: readonly BlockNode[]): void {
        for (const blk of list) {
            if (isBlockLocked(blk)) lockedSet.add(blk.id);
            for (const sub of getChildLists(blk)) walk(sub);
        }
    }
    walk(blocks);
    return ids.filter((id) => !lockedSet.has(id));
}
