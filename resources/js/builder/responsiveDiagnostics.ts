import type { BlockNode, Breakpoint } from './types';

function readResponsiveValue(style: Record<string, any>, prop: string, bp: Breakpoint): string {
    const read = (b: Breakpoint): string => {
        const raw = style?.[b]?.normal?.[prop];
        return typeof raw === 'string' ? raw.trim() : '';
    };
    const own = read(bp);
    if (own !== '') return own;
    if (bp === 'mobile') {
        const fromTablet = read('tablet');
        if (fromTablet !== '') return fromTablet;
        return read('base');
    }
    if (bp === 'tablet') return read('base');
    return '';
}

export interface ResponsiveDiagnostic {
    id: string;
    blockId: string;
    severity: 'warning' | 'info';
    category:
        | 'overflow'
        | 'padding'
        | 'typography'
        | 'grid'
        | 'positioning'
        | 'visibility'
        | 'touch-target';
    message: string;
    recommendation: string;
    safeFix?: { prop: string; value: string; label: string };
}

function parsePx(val: string): number | null {
    const trimmed = val.trim();
    const pxMatch = trimmed.match(/^(-?\d+(?:\.\d+)?)px$/i);
    if (pxMatch) return parseFloat(pxMatch[1]);
    const remMatch = trimmed.match(/^(-?\d+(?:\.\d+)?)rem$/i);
    if (remMatch) return parseFloat(remMatch[1]) * 16;
    return null;
}

export function analyzeResponsiveBlock(
    block: BlockNode,
    viewportWidth: number,
    bp: Breakpoint,
): ResponsiveDiagnostic[] {
    const issues: ResponsiveDiagnostic[] = [];
    const style = (block.data?.style ?? {}) as Record<string, any>;
    const get = (prop: string) => readResponsiveValue(style, prop, bp);

    // 1. Fixed width exceeding viewport
    const widthVal = get('width');
    const widthPx = parsePx(widthVal);
    if (widthPx !== null && widthPx > viewportWidth) {
        issues.push({
            id: `${block.id}-width-overflow`,
            blockId: block.id,
            severity: 'warning',
            category: 'overflow',
            message: `Fixed width (${widthVal}) exceeds ${viewportWidth}px viewport.`,
            recommendation: 'Use 100% width or max-width on smaller screens to prevent horizontal overflow.',
            safeFix: { prop: 'width', value: '100%', label: 'Set width: 100%' },
        });
    }

    // 2. Excessive mobile padding
    if (bp === 'mobile') {
        for (const side of ['padding_left', 'padding_right', 'padding']) {
            const pVal = get(side);
            const pPx = parsePx(pVal);
            if (pPx !== null && pPx > 40) {
                issues.push({
                    id: `${block.id}-${side}-excessive`,
                    blockId: block.id,
                    severity: 'warning',
                    category: 'padding',
                    message: `Excessive mobile ${side.replace('_', '-')} (${pVal}).`,
                    recommendation: 'Reduce mobile horizontal padding to 16px for better readability.',
                    safeFix: { prop: side, value: '16px', label: 'Set to 16px' },
                });
                break;
            }
        }
    }

    // 3. Oversized mobile typography
    if (bp === 'mobile') {
        const fsVal = get('font_size');
        const fsPx = parsePx(fsVal);
        if (fsPx !== null && fsPx > 48) {
            issues.push({
                id: `${block.id}-font-oversized`,
                blockId: block.id,
                severity: 'warning',
                category: 'typography',
                message: `Oversized mobile font size (${fsVal}).`,
                recommendation: 'Scale headings down on mobile (e.g., 32px or clamp()) to avoid text clipping.',
                safeFix: { prop: 'font_size', value: '32px', label: 'Set font-size: 32px' },
            });
        }
    }

    // 4. Grid column overflow on mobile
    if (bp === 'mobile') {
        const cols = get('grid_columns');
        const repeatMatch = cols.match(/repeat\(\s*(\d+)/i);
        const colCount = repeatMatch ? parseInt(repeatMatch[1], 10) : cols.trim() ? cols.trim().split(/\s+/).length : 0;
        if (colCount >= 3) {
            issues.push({
                id: `${block.id}-grid-overflow`,
                blockId: block.id,
                severity: 'warning',
                category: 'grid',
                message: `Grid has ${colCount} columns on mobile (${viewportWidth}px).`,
                recommendation: 'Stack grid items into 1 column on mobile to prevent cramped cells.',
                safeFix: { prop: 'grid_columns', value: '1fr', label: 'Stack to 1 column' },
            });
        }
    }

    // 5. Absolute positioning on mobile
    if (bp === 'mobile' && get('position') === 'absolute') {
        issues.push({
            id: `${block.id}-abs-mobile`,
            blockId: block.id,
            severity: 'info',
            category: 'positioning',
            message: 'Element uses position: absolute on mobile.',
            recommendation: 'Verify it does not overflow its container or switch to relative on mobile.',
            safeFix: { prop: 'position', value: 'relative', label: 'Set position: relative' },
        });
    }

    // 6. Hidden content on mobile/tablet
    if (bp !== 'base' && (get('display') === 'none' || get('visibility') === 'hidden')) {
        issues.push({
            id: `${block.id}-hidden`,
            blockId: block.id,
            severity: 'info',
            category: 'visibility',
            message: `Block is hidden on ${bp}.`,
            recommendation: 'Ensure essential content remains accessible to mobile users.',
        });
    }

    // 7. Touch-target size on buttons
    if (bp === 'mobile' && (block.type === 'button' || block.type === 'cta')) {
        const hPx = parsePx(get('height'));
        if (hPx !== null && hPx > 0 && hPx < 44) {
            issues.push({
                id: `${block.id}-touch-target`,
                blockId: block.id,
                severity: 'warning',
                category: 'touch-target',
                message: `Touch target height (${hPx}px) is below 44px minimum.`,
                recommendation: 'Increase button height to at least 44px for mobile accessibility.',
                safeFix: { prop: 'min_height', value: '44px', label: 'Set min-height: 44px' },
            });
        }
    }

    return issues;
}

export function analyzeResponsiveDocument(
    blocks: BlockNode[],
    viewportWidth: number,
    bp: Breakpoint,
): ResponsiveDiagnostic[] {
    const all: ResponsiveDiagnostic[] = [];
    const walk = (list: BlockNode[]) => {
        for (const blk of list) {
            all.push(...analyzeResponsiveBlock(blk, viewportWidth, bp));
            if (Array.isArray(blk.data?.blocks) && blk.data.blocks.length > 0) {
                walk(blk.data.blocks as BlockNode[]);
            }
        }
    };
    walk(blocks);
    return all;
}
