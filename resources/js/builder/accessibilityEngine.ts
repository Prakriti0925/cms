import type { BlockNode } from './types';

export type DiagnosticSeverity = 'critical' | 'serious' | 'moderate' | 'info';

export interface AccessibilityIssue {
    id: string;
    blockId: string | null;
    severity: DiagnosticSeverity;
    rule: string;
    message: string;
    recommendation: string;
    automated: boolean;
    safeFix?: { prop: string; value: string; label: string };
}

export function analyzeAccessibilityDocument(
    blocks: BlockNode[],
    iframeDoc?: Document | null,
    iframeWin?: Window | null,
): AccessibilityIssue[] {
    const issues: AccessibilityIssue[] = [];
    const seenHtmlIds = new Set<string>();
    let h1Count = 0;
    let lastHeadingLevel = 0;

    const walk = (list: BlockNode[]) => {
        for (const blk of list) {
            const data = (blk.data ?? {}) as Record<string, any>;

            // Duplicate HTML IDs
            if (typeof data.html_id === 'string' && data.html_id.trim() !== '') {
                const hid = data.html_id.trim();
                if (seenHtmlIds.has(hid)) {
                    issues.push({
                        id: `${blk.id}-dup-id`,
                        blockId: blk.id,
                        severity: 'serious',
                        rule: 'duplicate-id',
                        message: `Duplicate HTML id "#${hid}".`,
                        recommendation: 'Use unique HTML IDs for valid ARIA and anchor references.',
                        automated: true,
                    });
                }
                seenHtmlIds.add(hid);
            }

            // Missing image alt (skip decorative)
            if (blk.type === 'image') {
                const alt = typeof data.alt === 'string' ? data.alt.trim() : '';
                if (!alt && !data.decorative) {
                    issues.push({
                        id: `${blk.id}-img-alt`,
                        blockId: blk.id,
                        severity: 'critical',
                        rule: 'image-alt',
                        message: 'Image is missing alt text.',
                        recommendation: 'Add descriptive alt text or mark the image as decorative.',
                        automated: true,
                    });
                }
            }

            // Heading hierarchy
            if (blk.type === 'heading') {
                const levelStr = String(data.level ?? 'h2').toLowerCase();
                const level = parseInt(levelStr.replace('h', ''), 10) || 2;
                if (level === 1) {
                    h1Count++;
                    if (h1Count > 1) {
                        issues.push({
                            id: `${blk.id}-multi-h1`,
                            blockId: blk.id,
                            severity: 'moderate',
                            rule: 'heading-order',
                            message: 'Multiple H1 headings detected on the page.',
                            recommendation: 'Keep a single primary H1 and use H2–H6 for subheadings.',
                            automated: true,
                        });
                    }
                }
                if (lastHeadingLevel > 0 && level > lastHeadingLevel + 1) {
                    issues.push({
                        id: `${blk.id}-heading-skip`,
                        blockId: blk.id,
                        severity: 'moderate',
                        rule: 'heading-order',
                        message: `Heading level skipped from H${lastHeadingLevel} to H${level}.`,
                        recommendation: `Use H${lastHeadingLevel + 1} to maintain a logical document outline.`,
                        automated: true,
                    });
                }
                lastHeadingLevel = level;
            }

            // Empty button / link
            if (blk.type === 'button' || blk.type === 'cta') {
                const label = String(data.label ?? data.text ?? '').trim();
                const aria = String(data.aria_label ?? '').trim();
                if (!label && !aria) {
                    issues.push({
                        id: `${blk.id}-empty-btn`,
                        blockId: blk.id,
                        severity: 'critical',
                        rule: 'button-name',
                        message: 'Button has no accessible name.',
                        recommendation: 'Provide visible button text or an aria-label.',
                        automated: true,
                    });
                }
            }

            if (Array.isArray(data.blocks) && data.blocks.length > 0) {
                walk(data.blocks as BlockNode[]);
            }
        }
    };

    walk(blocks);

    // Live iframe DOM checks when available
    if (iframeDoc && iframeWin) {
        if (!iframeDoc.documentElement.getAttribute('lang')) {
            issues.push({
                id: 'doc-missing-lang',
                blockId: null,
                severity: 'serious',
                rule: 'html-has-lang',
                message: 'Document <html> element is missing a lang attribute.',
                recommendation: 'Ensure the page layout declares lang="en" (or the active locale).',
                automated: true,
            });
        }

        // Check form inputs without labels
        const inputs = Array.from(iframeDoc.querySelectorAll('input, select, textarea'));
        for (const inp of inputs) {
            if ((inp as HTMLInputElement).type === 'hidden') continue;
            const id = inp.getAttribute('id');
            const hasLabel = Boolean(
                inp.getAttribute('aria-label')
                || inp.getAttribute('aria-labelledby')
                || (id && iframeDoc.querySelector(`label[for="${CSS.escape(id)}"]`)),
            );
            if (!hasLabel) {
                const host = inp.closest('[data-cms-block-id]') as HTMLElement | null;
                issues.push({
                    id: `form-label-${host?.dataset.cmsBlockId ?? 'page'}`,
                    blockId: host?.dataset.cmsBlockId ?? null,
                    severity: 'serious',
                    rule: 'label',
                    message: 'Form control is missing an associated <label> or aria-label.',
                    recommendation: 'Associate a visible label or aria-label with every input.',
                    automated: true,
                });
                break;
            }
        }
    }

    return issues;
}
