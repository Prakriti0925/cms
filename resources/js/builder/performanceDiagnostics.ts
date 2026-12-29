import type { BlockNode } from './types';

export interface PerformanceIssue {
    id: string;
    blockId: string | null;
    severity: 'critical' | 'serious' | 'moderate' | 'info';
    category: 'images' | 'dom' | 'css' | 'effects' | 'animation';
    message: string;
    recommendation: string;
    measured: boolean;
}

function measureDomDepth(el: Element, depth = 0): number {
    let max = depth;
    for (const child of Array.from(el.children)) {
        const d = measureDomDepth(child, depth + 1);
        if (d > max) max = d;
    }
    return max;
}

export function analyzePerformanceDocument(
    blocks: BlockNode[],
    iframeDoc?: Document | null,
): PerformanceIssue[] {
    const issues: PerformanceIssue[] = [];
    let expensiveEffectCount = 0;

    const walk = (list: BlockNode[]) => {
        for (const blk of list) {
            const style = (blk.data?.style ?? {}) as Record<string, any>;
            const base = style?.base?.normal ?? {};
            if (base.backdrop_filter || (typeof base.filter === 'string' && base.filter.includes('blur'))) {
                expensiveEffectCount++;
            }
            if (Array.isArray(blk.data?.blocks) && blk.data.blocks.length > 0) {
                walk(blk.data.blocks as BlockNode[]);
            }
        }
    };
    walk(blocks);

    if (expensiveEffectCount >= 4) {
        issues.push({
            id: 'perf-expensive-effects',
            blockId: null,
            severity: 'moderate',
            category: 'effects',
            message: `${expensiveEffectCount} blocks use blur or backdrop-filter effects.`,
            recommendation: 'Limit blur/backdrop-filter layers on mobile to maintain 60fps scrolling.',
            measured: false,
        });
    }

    if (iframeDoc) {
        const allNodes = iframeDoc.querySelectorAll('*').length;
        if (allNodes > 800) {
            issues.push({
                id: 'perf-dom-nodes',
                blockId: null,
                severity: 'serious',
                category: 'dom',
                message: `High DOM node count (${allNodes} elements).`,
                recommendation: 'Simplify deeply nested sections or split content across pages.',
                measured: true,
            });
        }

        const depth = iframeDoc.body ? measureDomDepth(iframeDoc.body, 0) : 0;
        if (depth > 16) {
            issues.push({
                id: 'perf-dom-depth',
                blockId: null,
                severity: 'moderate',
                category: 'dom',
                message: `Excessive DOM nesting depth (${depth} levels).`,
                recommendation: 'Flatten unnecessary wrapper containers to improve layout performance.',
                measured: true,
            });
        }

        const imgs = Array.from(iframeDoc.querySelectorAll('img'));
        for (const img of imgs) {
            const host = img.closest('[data-cms-block-id]') as HTMLElement | null;
            const blockId = host?.dataset.cmsBlockId ?? null;
            if (!img.getAttribute('width') || !img.getAttribute('height')) {
                issues.push({
                    id: `perf-img-dims-${blockId ?? img.src.slice(-12)}`,
                    blockId,
                    severity: 'moderate',
                    category: 'images',
                    message: 'Image is missing explicit width/height attributes (CLS risk).',
                    recommendation: 'Set explicit dimensions or aspect-ratio to prevent layout shift.',
                    measured: true,
                });
                break;
            }
        }

        let totalCssBytes = 0;
        for (const styleEl of Array.from(iframeDoc.querySelectorAll('style'))) {
            totalCssBytes += (styleEl.textContent ?? '').length;
        }
        if (totalCssBytes > 50_000) {
            issues.push({
                id: 'perf-css-size',
                blockId: null,
                severity: 'moderate',
                category: 'css',
                message: `Compiled inline CSS is ${Math.round(totalCssBytes / 1024)}KB.`,
                recommendation: 'Consolidate repeated block styles into reusable Global Classes.',
                measured: true,
            });
        }
    }

    return issues;
}
