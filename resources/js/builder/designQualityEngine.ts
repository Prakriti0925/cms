import type { BlockNode } from './types';

export interface DesignQualityIssue {
    id: string;
    blockId: string | null;
    severity: 'moderate' | 'info';
    category: 'typography' | 'radii' | 'shadows' | 'spacing';
    message: string;
    recommendation: string;
}

export function analyzeDesignQualityDocument(blocks: BlockNode[]): DesignQualityIssue[] {
    const issues: DesignQualityIssue[] = [];
    const fontSizes = new Set<string>();
    const radii = new Set<string>();
    const shadows = new Set<string>();

    const walk = (list: BlockNode[]) => {
        for (const blk of list) {
            const base = (blk.data?.style as Record<string, any>)?.base?.normal ?? {};
            if (typeof base.font_size === 'string' && base.font_size.trim()) fontSizes.add(base.font_size.trim());
            if (typeof base.border_radius === 'string' && base.border_radius.trim()) radii.add(base.border_radius.trim());
            if (typeof base.box_shadow === 'string' && base.box_shadow.trim() && base.box_shadow !== 'none') {
                shadows.add(base.box_shadow.trim());
            }
            if (Array.isArray(blk.data?.blocks) && blk.data.blocks.length > 0) {
                walk(blk.data.blocks as BlockNode[]);
            }
        }
    };
    walk(blocks);

    if (fontSizes.size > 6) {
        issues.push({
            id: 'dq-font-scale',
            blockId: null,
            severity: 'info',
            category: 'typography',
            message: `${fontSizes.size} distinct font sizes used across this page.`,
            recommendation: 'Standardize typography using your Global Design System scale.',
        });
    }

    if (radii.size > 4) {
        issues.push({
            id: 'dq-radii',
            blockId: null,
            severity: 'info',
            category: 'radii',
            message: `${radii.size} distinct border-radius values detected.`,
            recommendation: 'Limit border radii to 2–3 consistent tokens (e.g., sm, md, lg).',
        });
    }

    if (shadows.size > 3) {
        issues.push({
            id: 'dq-shadows',
            blockId: null,
            severity: 'info',
            category: 'shadows',
            message: `${shadows.size} distinct box-shadow styles detected.`,
            recommendation: 'Use consistent elevation tokens for a cohesive visual hierarchy.',
        });
    }

    return issues;
}
