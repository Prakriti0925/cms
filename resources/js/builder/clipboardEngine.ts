/**
 * Phase 41.8 — Professional Copy/Paste Styles & Blocks Engine.
 * Validated internal clipboard model with UUID remapping, structure-only paste,
 * and full/responsive/cross-breakpoint style pasting.
 */

import type { BlockNode, Breakpoint } from './types';
import { cloneBlockWithNewIds } from './duplicationEngine.ts';

export type PasteBlockMode = 'full' | 'structure';
export type PasteStyleMode = 'all' | 'responsive_only' | 'across_breakpoints';

export interface ClipboardPayload {
    version: 1;
    kind: 'blocks' | 'styles';
    blocks?: BlockNode[];
    style?: Record<string, any>;
    sourceBreakpoint?: Breakpoint;
    createdAt: number;
}

function deepClone<T>(val: T): T {
    return JSON.parse(JSON.stringify(val));
}

function stripStylesRecursive(node: BlockNode): BlockNode {
    const cloned = deepClone(node);
    if (cloned.data && 'style' in cloned.data) {
        cloned.data.style = {};
    }
    if (Array.isArray(cloned.data?.blocks)) {
        cloned.data.blocks = cloned.data.blocks.map((c: BlockNode) => stripStylesRecursive(c));
    }
    if (Array.isArray(cloned.data?.columns)) {
        cloned.data.columns = cloned.data.columns.map((col: any) => ({
            ...col,
            blocks: Array.isArray(col?.blocks) ? col.blocks.map((c: BlockNode) => stripStylesRecursive(c)) : col?.blocks,
        }));
    }
    return cloned;
}

export function createBlocksClipboard(blocks: readonly BlockNode[]): ClipboardPayload {
    return {
        version: 1,
        kind: 'blocks',
        blocks: deepClone([...blocks]),
        createdAt: Date.now(),
    };
}

export function createStyleClipboard(
    style: Record<string, any> | undefined,
    sourceBreakpoint: Breakpoint = 'base',
): ClipboardPayload {
    return {
        version: 1,
        kind: 'styles',
        style: deepClone(style && typeof style === 'object' ? style : {}),
        sourceBreakpoint,
        createdAt: Date.now(),
    };
}

export function validateClipboardPayload(raw: unknown): ClipboardPayload | null {
    if (!raw || typeof raw !== 'object') return null;
    const obj = raw as Record<string, unknown>;
    if (obj.version !== 1) return null;
    if (obj.kind === 'blocks') {
        if (!Array.isArray(obj.blocks) || obj.blocks.length === 0) return null;
        for (const b of obj.blocks) {
            if (!b || typeof b !== 'object' || typeof (b as any).id !== 'string' || typeof (b as any).type !== 'string') {
                return null;
            }
        }
        return obj as unknown as ClipboardPayload;
    }
    if (obj.kind === 'styles') {
        if (!obj.style || typeof obj.style !== 'object' || Array.isArray(obj.style)) return null;
        return obj as unknown as ClipboardPayload;
    }
    return null;
}

/**
 * Prepare clipboard blocks for pasting: remap all UUIDs, strip unique HTML IDs,
 * and optionally strip styles when pasting structure only.
 */
export function prepareBlocksForPaste(
    payload: unknown,
    makeId: () => string,
    mode: PasteBlockMode = 'full',
): BlockNode[] {
    const valid = validateClipboardPayload(payload);
    if (!valid || valid.kind !== 'blocks' || !valid.blocks) return [];
    return valid.blocks.map((blk) => {
        const { block: cloned } = cloneBlockWithNewIds(blk, makeId);
        return mode === 'structure' ? stripStylesRecursive(cloned) : cloned;
    });
}

/**
 * Merge copied styles into a target block's responsive style object.
 */
export function mergePastedStyles(
    targetStyle: Record<string, any> | undefined,
    sourceStyle: Record<string, any> | undefined,
    mode: PasteStyleMode = 'all',
    targetBp: Breakpoint = 'base',
    sourceBp: Breakpoint = 'base',
): Record<string, any> {
    const target = deepClone(targetStyle && typeof targetStyle === 'object' ? targetStyle : {});
    const source = deepClone(sourceStyle && typeof sourceStyle === 'object' ? sourceStyle : {});

    if (mode === 'all') {
        return source;
    }

    if (mode === 'responsive_only') {
        if (source.tablet && typeof source.tablet === 'object') target.tablet = source.tablet;
        if (source.mobile && typeof source.mobile === 'object') target.mobile = source.mobile;
        return target;
    }

    // across_breakpoints: copy sourceBp into targetBp
    if (source[sourceBp] && typeof source[sourceBp] === 'object') {
        target[targetBp] = source[sourceBp];
    }
    return target;
}
