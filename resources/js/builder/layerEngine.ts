import type { BlockNode } from './types';
import { findBlockLocation } from './tree.ts';

export type LayerAction = 'front' | 'forward' | 'backward' | 'back';

/**
 * Reorder a block within its own parent array (front = end of list / highest paint order,
 * back = start of list / lowest paint order), preserving UUIDs and nested isolation.
 */
export function reorderLayer(
    blocks: BlockNode[],
    id: string,
    action: LayerAction,
): { blocks: BlockNode[]; changed: boolean } {
    const cloned: BlockNode[] = JSON.parse(JSON.stringify(blocks));
    const loc = findBlockLocation(cloned, id);
    if (!loc) return { blocks, changed: false };

    const { list, index } = loc;
    let targetIndex = index;
    if (action === 'front') targetIndex = list.length - 1;
    else if (action === 'forward') targetIndex = Math.min(list.length - 1, index + 1);
    else if (action === 'backward') targetIndex = Math.max(0, index - 1);
    else if (action === 'back') targetIndex = 0;

    if (targetIndex === index) {
        return { blocks, changed: false };
    }

    const [node] = list.splice(index, 1);
    list.splice(targetIndex, 0, node);
    return { blocks: cloned, changed: true };
}
