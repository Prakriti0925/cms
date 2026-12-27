import type { BlockNode, Breakpoint, StyleState } from './types';
import { resolveStyleValue } from './responsiveStyle.ts';

export type DiagnosticCategory = 'layout' | 'accessibility' | 'consistency';
export type DiagnosticSeverity = 'critical' | 'warning' | 'suggestion';

export interface LayoutDiagnostic {
    id: string;
    category: DiagnosticCategory;
    severity: DiagnosticSeverity;
    title: string;
    detail: string;
    fixLabel?: string;
    fixStyles?: Record<string, string>;
    fixFields?: Record<string, unknown>;
}

export interface PageLayoutDiagnostic extends LayoutDiagnostic {
    blockId: string;
    blockType: string;
    blockLabel: string;
}

function walkBlocks(blocks: BlockNode[], visitor: (blk: BlockNode) => void): void {
    for (const blk of blocks) {
        visitor(blk);
        if (Array.isArray(blk.data?.blocks)) {
            walkBlocks(blk.data.blocks as BlockNode[], visitor);
        }
        if (Array.isArray(blk.data?.columns)) {
            for (const col of blk.data.columns as Array<{ blocks?: BlockNode[] }>) {
                if (Array.isArray(col?.blocks)) walkBlocks(col.blocks, visitor);
            }
        }
    }
}

function getBlockLabel(blk: BlockNode): string {
    return typeof blk.data?._label === 'string' && blk.data._label.trim() !== ''
        ? blk.data._label.trim()
        : blk.type;
}

/**
 * Accessibility audit across the entire page tree:
 * - Images missing alt text (respects decorative / aria_hidden flags)
 * - Heading hierarchy (multiple H1, skipped levels like H1 -> H3)
 * - Buttons with empty label and no aria_label
 * - Links with empty or non-descriptive text ("click here", "here", "link")
 */
export function analyzePageAccessibility(blocks: BlockNode[]): PageLayoutDiagnostic[] {
    const out: PageLayoutDiagnostic[] = [];
    let h1Count = 0;
    let lastHeadingLevel: number | null = null;
    const genericLinkRx = /^(?:click\s+here|here|link|read\s+more|more)$/i;

    walkBlocks(blocks, (blk) => {
        const data = (blk.data && typeof blk.data === 'object' ? blk.data : {}) as Record<string, any>;
        const label = getBlockLabel(blk);

        // 1. Images
        const hasImageSrc =
            blk.type === 'image' ||
            (typeof data.media_url === 'string' && data.media_url.trim() !== '') ||
            (typeof data.image_url === 'string' && data.image_url.trim() !== '');
        if (hasImageSrc) {
            const isDecorative = data.decorative === true || data.aria_hidden === true || data.role === 'presentation';
            const alt = typeof data.alt === 'string' ? data.alt.trim() : '';
            if (!isDecorative && alt === '') {
                out.push({
                    id: 'a11y-missing-alt',
                    category: 'accessibility',
                    severity: 'critical',
                    blockId: blk.id,
                    blockType: blk.type,
                    blockLabel: label,
                    title: 'Image missing alt text',
                    detail: 'Provide descriptive alt text for screen readers, or mark the image as decorative.',
                });
            }
        }

        // 2. Heading hierarchy
        if (blk.type === 'heading') {
            const rawLevel = String(data.level ?? data.tag ?? 'h2').toLowerCase();
            const m = rawLevel.match(/^h([1-6])$/);
            const level = m ? Number(m[1]) : 2;
            if (level === 1) {
                h1Count++;
                if (h1Count > 1) {
                    out.push({
                        id: 'a11y-multiple-h1',
                        category: 'accessibility',
                        severity: 'warning',
                        blockId: blk.id,
                        blockType: blk.type,
                        blockLabel: label,
                        title: 'Multiple H1 headings on page',
                        detail: 'Pages should typically have a single primary H1 heading for clear document structure.',
                        fixLabel: 'Change to H2',
                        fixFields: { level: 'h2' },
                    });
                }
            }
            if (lastHeadingLevel !== null && level > lastHeadingLevel + 1) {
                const expected = `h${lastHeadingLevel + 1}`;
                out.push({
                    id: 'a11y-heading-skip',
                    category: 'accessibility',
                    severity: 'warning',
                    blockId: blk.id,
                    blockType: blk.type,
                    blockLabel: label,
                    title: `Skipped heading level (H${lastHeadingLevel} → H${level})`,
                    detail: `Avoid skipping heading levels. Consider using ${expected.toUpperCase()} here.`,
                    fixLabel: `Change to ${expected.toUpperCase()}`,
                    fixFields: { level: expected },
                });
            }
            lastHeadingLevel = level;
        }

        // 3. Buttons
        if (blk.type === 'button') {
            const text = String(data.label ?? data.text ?? '').trim();
            const ariaLabel = String(data.aria_label ?? data.ariaLabel ?? '').trim();
            if (text === '' && ariaLabel === '') {
                out.push({
                    id: 'a11y-button-empty',
                    category: 'accessibility',
                    severity: 'critical',
                    blockId: blk.id,
                    blockType: blk.type,
                    blockLabel: label,
                    title: 'Button missing accessible label',
                    detail: 'Add visible button text or an aria_label for icon-only buttons.',
                });
            }
        }

        // 4. Links
        if (blk.type === 'link' || (blk.type === 'button' && typeof data.url === 'string' && data.url.trim() !== '')) {
            const text = String(data.label ?? data.text ?? '').trim();
            const ariaLabel = String(data.aria_label ?? data.ariaLabel ?? '').trim();
            if (blk.type === 'link' && text === '' && ariaLabel === '') {
                out.push({
                    id: 'a11y-link-empty',
                    category: 'accessibility',
                    severity: 'critical',
                    blockId: blk.id,
                    blockType: blk.type,
                    blockLabel: label,
                    title: 'Link missing accessible name',
                    detail: 'Links must have visible text or an aria_label describing the destination.',
                });
            } else if (text !== '' && genericLinkRx.test(text) && ariaLabel === '') {
                out.push({
                    id: 'a11y-link-generic',
                    category: 'accessibility',
                    severity: 'warning',
                    blockId: blk.id,
                    blockType: blk.type,
                    blockLabel: label,
                    title: `Non-descriptive link text ("${text}")`,
                    detail: 'Use descriptive link text that explains where the link goes out of context.',
                });
            }
        }
    });

    return out;
}

/**
 * Advisory design-consistency analysis across the page tree:
 * - Excessive inline font-size variations (> 5 distinct raw sizes)
 * - Repeated raw non-tokenized colors (same hex/rgb used >= 3 times)
 * - Inconsistent vertical padding values (> 6 distinct raw values)
 */
export function analyzePageConsistency(
    blocks: BlockNode[],
    bp: Breakpoint,
    st: StyleState = 'normal',
): PageLayoutDiagnostic[] {
    const out: PageLayoutDiagnostic[] = [];
    const fontSizes = new Map<string, BlockNode>();
    const rawColors = new Map<string, BlockNode[]>();
    const rawSpacings = new Map<string, BlockNode>();

    walkBlocks(blocks, (blk) => {
        const styleObj = (blk.data?.style && typeof blk.data.style === 'object' ? blk.data.style : null) as Record<string, any> | null;
        if (!styleObj) return;

        const fs = resolveStyleValue(styleObj, 'font_size', bp, st).value;
        if (fs && !fs.startsWith('var(')) {
            fontSizes.set(fs.toLowerCase(), blk);
        }

        for (const cProp of ['color', 'text_color', 'background', 'bg_color']) {
            const c = resolveStyleValue(styleObj, cProp, bp, st).value;
            if (c && !c.startsWith('var(') && c !== 'transparent' && c !== 'inherit') {
                const key = c.toLowerCase();
                const list = rawColors.get(key) ?? [];
                list.push(blk);
                rawColors.set(key, list);
            }
        }

        for (const sProp of ['padding_top', 'padding_bottom']) {
            const sp = resolveStyleValue(styleObj, sProp, bp, st).value;
            if (sp && !sp.startsWith('var(') && sp !== '0' && sp !== '0px') {
                rawSpacings.set(sp.toLowerCase(), blk);
            }
        }
    });

    if (fontSizes.size > 5) {
        const first = Array.from(fontSizes.values())[0];
        out.push({
            id: 'consistency-font-sizes',
            category: 'consistency',
            severity: 'suggestion',
            blockId: first.id,
            blockType: first.type,
            blockLabel: getBlockLabel(first),
            title: `${fontSizes.size} distinct inline font sizes`,
            detail: 'Consider consolidating typography into Global Design System presets for visual hierarchy.',
        });
    }

    for (const [color, nodes] of rawColors.entries()) {
        if (nodes.length >= 3) {
            const first = nodes[0];
            out.push({
                id: `consistency-color-${color.replace(/[^a-z0-9]/g, '')}`,
                category: 'consistency',
                severity: 'suggestion',
                blockId: first.id,
                blockType: first.type,
                blockLabel: getBlockLabel(first),
                title: `Color ${color} repeated ${nodes.length} times`,
                detail: 'Promote repeated raw colors to a Global Design Token so updates stay synchronized.',
            });
        }
    }

    if (rawSpacings.size > 6) {
        const first = Array.from(rawSpacings.values())[0];
        out.push({
            id: 'consistency-spacing-drift',
            category: 'consistency',
            severity: 'suggestion',
            blockId: first.id,
            blockType: first.type,
            blockLabel: getBlockLabel(first),
            title: `${rawSpacings.size} distinct vertical padding values`,
            detail: 'Standardize section spacing using Global Spacing Tokens for cleaner rhythm.',
        });
    }

    return out;
}

/**
 * Recursively scan an entire page document tree for layout, accessibility, and design consistency issues.
 */
export function analyzePageLayout(
    blocks: BlockNode[],
    bp: Breakpoint,
    st: StyleState = 'normal',
): PageLayoutDiagnostic[] {
    const out: PageLayoutDiagnostic[] = [];

    walkBlocks(blocks, (blk) => {
        const styleObj = (blk.data?.style && typeof blk.data.style === 'object' ? blk.data.style : null) as Record<string, any> | null;
        const blockLabel = getBlockLabel(blk);
        const items = analyzeBlockLayout(styleObj, bp, st);
        for (const item of items) {
            out.push({
                ...item,
                blockId: blk.id,
                blockType: blk.type,
                blockLabel,
            });
        }
    });

    return [
        ...out,
        ...analyzePageAccessibility(blocks),
        ...analyzePageConsistency(blocks, bp, st),
    ];
}

/**
 * Analyze a block's resolved layout styles at the active breakpoint and return
 * actionable diagnostics with safe, undoable one-click fixes.
 */
export function analyzeBlockLayout(
    styleObj: Record<string, any> | undefined | null,
    bp: Breakpoint,
    st: StyleState = 'normal',
): LayoutDiagnostic[] {
    const diagnostics: LayoutDiagnostic[] = [];
    const val = (prop: string) => resolveStyleValue(styleObj, prop, bp, st).value;

    const width = val('width');
    const maxWidth = val('max_width');
    const pxWidthMatch = width.match(/^(\d+(?:\.\d+)?)px$/i);
    if (pxWidthMatch && Number(pxWidthMatch[1]) > 420 && !maxWidth) {
        diagnostics.push({
            id: 'fixed-width-overflow',
            category: 'layout',
            severity: 'warning',
            title: `Fixed width (${width}) may overflow mobile`,
            detail: 'Use width: 100% with max-width so narrow viewports do not scroll horizontally.',
            fixLabel: 'Use responsive max-width',
            fixStyles: { width: '100%', max_width: width },
        });
    }

    const height = val('height');
    const pxHeightMatch = height.match(/^(\d+(?:\.\d+)?)px$/i);
    if (pxHeightMatch && Number(pxHeightMatch[1]) > 0) {
        diagnostics.push({
            id: 'fixed-height-clip',
            category: 'layout',
            severity: 'suggestion',
            title: `Fixed height (${height}) may clip content`,
            detail: 'Switching to min-height lets content expand naturally on smaller screens.',
            fixLabel: 'Convert to min-height',
            fixStyles: { height: 'auto', min_height: height },
        });
    }

    const display = val('display');
    const flexDir = val('flex_direction');
    const flexWrap = val('flex_wrap');
    if ((display === 'flex' || display === 'inline-flex') && (flexDir === 'row' || flexDir === 'row-reverse') && flexWrap !== 'wrap') {
        diagnostics.push({
            id: 'flex-row-nowrap',
            category: 'layout',
            severity: 'suggestion',
            title: 'Horizontal Flexbox without wrap',
            detail: 'Enable flex-wrap: wrap so items wrap cleanly on narrow containers.',
            fixLabel: 'Enable wrap',
            fixStyles: { flex_wrap: 'wrap' },
        });
    }

    const gridCols = val('grid_columns');
    if ((display === 'grid' || display === 'inline-grid') && gridCols && !/auto-fit|auto-fill/i.test(gridCols)) {
        diagnostics.push({
            id: 'grid-rigid-tracks',
            category: 'layout',
            severity: 'suggestion',
            title: 'Fixed column count on Grid',
            detail: 'Auto-fit responsive tracks adapt automatically to any container width.',
            fixLabel: 'Use auto-fit grid',
            fixStyles: { grid_columns: 'repeat(auto-fit, minmax(min(100%, 260px), 1fr))' },
        });
    }

    return diagnostics;
}
