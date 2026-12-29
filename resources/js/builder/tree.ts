import type { BlockNode } from './types';

export interface BlockLocation {
    list: BlockNode[];
    index: number;
    parent: BlockNode | null;
    slotIndex: number;
}

const CONTAINER_TYPES = new Set([
    'div_block',
    'flexbox',
    'grid',
    'columns',
    'callout',
    'tabs',
    'accordion',
    'carousel',
]);

export function isContainerBlock(block: BlockNode): boolean {
    return CONTAINER_TYPES.has(block.type);
}

/**
 * Return all child block arrays owned by a container block.
 * Supports both `data.blocks` (Flexbox, Grid, Div Block, Callout, etc.)
 * and `data.columns[i].blocks` (Columns block).
 */
export function getChildLists(block: BlockNode): BlockNode[][] {
    const lists: BlockNode[][] = [];
    const data = block.data;

    if (Array.isArray(data?.blocks)) {
        lists.push(data.blocks as BlockNode[]);
    }

    if (Array.isArray(data?.columns)) {
        for (const col of data.columns as Array<Record<string, unknown>>) {
            if (col && typeof col === 'object' && Array.isArray(col.blocks)) {
                lists.push(col.blocks as BlockNode[]);
            }
        }
    }

    return lists;
}

export function walkBlocks(blocks: BlockNode[], visitor: (block: BlockNode, parent: BlockNode | null) => void, parent: BlockNode | null = null): void {
    for (const block of blocks) {
        visitor(block, parent);
        for (const childList of getChildLists(block)) {
            walkBlocks(childList, visitor, block);
        }
    }
}

export function findBlockLocation(blocks: BlockNode[], id: string, parent: BlockNode | null = null, slotIndex = 0): BlockLocation | null {
    for (let i = 0; i < blocks.length; i++) {
        const block = blocks[i];
        if (block.id === id) {
            return { list: blocks, index: i, parent, slotIndex };
        }
        const childLists = getChildLists(block);
        for (let s = 0; s < childLists.length; s++) {
            const found = findBlockLocation(childLists[s], id, block, s);
            if (found) return found;
        }
    }
    return null;
}

export function findBlockById(blocks: BlockNode[], id: string): BlockNode | null {
    const loc = findBlockLocation(blocks, id);
    return loc ? loc.list[loc.index] : null;
}

export function findRootBlockId(blocks: BlockNode[], id: string): string | null {
    for (const root of blocks) {
        if (root.id === id || isDescendant(root, id)) {
            return root.id;
        }
    }
    return null;
}

export function isDescendant(root: BlockNode, targetId: string): boolean {
    if (root.id === targetId) return true;
    for (const childList of getChildLists(root)) {
        for (const child of childList) {
            if (isDescendant(child, targetId)) return true;
        }
    }
    return false;
}

export function resolveContainerSlotList(blocks: BlockNode[], parentId: string, slotIndex = 0): BlockNode[] | null {
    const parent = findBlockById(blocks, parentId);
    if (!parent) return null;

    if (Array.isArray(parent.data.columns)) {
        const cols = parent.data.columns as Array<Record<string, unknown>>;
        const col = cols[slotIndex];
        if (col && typeof col === 'object') {
            if (!Array.isArray(col.blocks)) {
                col.blocks = [];
            }
            return col.blocks as BlockNode[];
        }
        return null;
    }

    if (!Array.isArray(parent.data.blocks)) {
        parent.data.blocks = [];
    }
    return parent.data.blocks as BlockNode[];
}

export function reassignIds(node: BlockNode, makeId: () => string): BlockNode {
    node.id = makeId();
    if (!node.schema_version) node.schema_version = 1;
    if (!node.data || typeof node.data !== 'object') node.data = {};
    for (const childList of getChildLists(node)) {
        for (const child of childList) {
            reassignIds(child, makeId);
        }
    }
    return node;
}

export function insertBlockAt(
    blocks: BlockNode[],
    node: BlockNode,
    position?: number,
    parentId?: string | null,
    slotIndex = 0,
): boolean {
    const targetList = parentId ? resolveContainerSlotList(blocks, parentId, slotIndex) : blocks;
    if (!targetList) return false;

    const idx = typeof position === 'number'
        ? Math.max(0, Math.min(position, targetList.length))
        : targetList.length;
    targetList.splice(idx, 0, node);
    return true;
}

export function removeBlockById(blocks: BlockNode[], id: string): BlockNode | null {
    const loc = findBlockLocation(blocks, id);
    if (!loc) return null;
    const [removed] = loc.list.splice(loc.index, 1);
    return removed ?? null;
}

export function duplicateBlockById(blocks: BlockNode[], id: string, makeId: () => string): BlockNode | null {
    const loc = findBlockLocation(blocks, id);
    if (!loc) return null;
    const copy = reassignIds(JSON.parse(JSON.stringify(loc.list[loc.index])) as BlockNode, makeId);
    loc.list.splice(loc.index + 1, 0, copy);
    return copy;
}

export function moveBlockById(
    blocks: BlockNode[],
    id: string,
    toIndex: number,
    targetParentId?: string | null,
    targetSlotIndex = 0,
): boolean {
    const loc = findBlockLocation(blocks, id);
    if (!loc) return false;

    const moving = loc.list[loc.index];

    // Move into a specific container block
    if (typeof targetParentId === 'string' && targetParentId !== '') {
        const targetParent = findBlockById(blocks, targetParentId);
        if (!targetParent || !isContainerBlock(targetParent)) {
            return false;
        }
        if (isDescendant(moving, targetParentId)) {
            return false; // Prevent illegal self-nesting / circular trees
        }
        const targetList = resolveContainerSlotList(blocks, targetParentId, targetSlotIndex);
        if (!targetList) return false;

        loc.list.splice(loc.index, 1);
        const clamped = Math.max(0, Math.min(toIndex, targetList.length));
        targetList.splice(clamped, 0, moving);
        return true;
    }

    // Explicitly move to root list (e.g. nested -> root)
    if (targetParentId === null) {
        if (loc.list === blocks) {
            const clamped = Math.max(0, Math.min(toIndex, blocks.length - 1));
            if (loc.index === clamped) return false;
            blocks.splice(loc.index, 1);
            blocks.splice(clamped, 0, moving);
            return true;
        }
        loc.list.splice(loc.index, 1);
        const clamped = Math.max(0, Math.min(toIndex, blocks.length));
        blocks.splice(clamped, 0, moving);
        return true;
    }

    // Default: reorder within current parent list
    const clamped = Math.max(0, Math.min(toIndex, loc.list.length - 1));
    if (loc.index === clamped) return false;
    loc.list.splice(loc.index, 1);
    loc.list.splice(clamped, 0, moving);
    return true;
}
