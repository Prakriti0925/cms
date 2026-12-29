import type { BlockNode, Breakpoint, StyleState } from './types';

export type SpecificityTuple = [number, number, number];

export interface ParsedDeclaration {
    property: string;
    value: string;
    important: boolean;
}

export interface CssVariableResolution {
    raw: string;
    resolved: string;
    tokenName: string | null;
}

export type StyleOrigin =
    | 'Global Design Token'
    | 'Global CSS Class'
    | 'Base Block Style'
    | 'Tablet Override'
    | 'Mobile Override'
    | 'Pseudo-State Override'
    | 'Inherited Parent Style';

export interface CascadeEntry {
    property: string;
    cssProperty: string;
    value: string;
    resolvedValue: string;
    origin: StyleOrigin;
    selector: string;
    specificity: SpecificityTuple;
    breakpoint: Breakpoint;
    styleState: StyleState;
    overridden: boolean;
    computedValue: string | null;
    verifiedByBrowser: boolean;
}

export const COMPUTED_STYLE_CATEGORIES: Record<string, string[]> = {
    Layout: ['display', 'position', 'top', 'right', 'bottom', 'left', 'z-index', 'overflow', 'width', 'height', 'max-width', 'min-height'],
    Flexbox: ['flex-direction', 'flex-wrap', 'justify-content', 'align-items', 'align-self', 'gap', 'flex-basis'],
    Grid: ['grid-template-columns', 'grid-template-rows', 'grid-auto-flow', 'grid-column', 'grid-row', 'place-items'],
    Spacing: ['margin-top', 'margin-right', 'margin-bottom', 'margin-left', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left'],
    Typography: ['font-family', 'font-size', 'font-weight', 'font-style', 'line-height', 'letter-spacing', 'text-align', 'color', 'text-decoration'],
    Background: ['background-color', 'background-image', 'background-size', 'background-position', 'background-repeat', 'background-clip'],
    Borders: ['border-width', 'border-style', 'border-color', 'border-radius', 'outline'],
    Effects: ['opacity', 'box-shadow', 'text-shadow', 'filter', 'backdrop-filter', 'mix-blend-mode', 'clip-path'],
    Transform: ['transform', 'transform-origin'],
    Animation: ['animation-name', 'animation-duration', 'animation-timing-function', 'transition'],
    Interaction: ['cursor', 'pointer-events', 'user-select'],
};

/**
 * Calculates CSS selector specificity as [idCount, classAttrPseudoClassCount, elementPseudoElementCount].
 */
export function calculateSpecificity(selector: string): SpecificityTuple {
    const clean = selector
        .replace(/\/\*[\s\S]*?\*\//g, '')
        .replace(/:not\(([^)]*)\)/g, ' $1 ')
        .trim();
    if (!clean) return [0, 0, 0];

    const ids = (clean.match(/#[a-zA-Z_-][\w-]*/g) ?? []).length;
    const classes = (clean.match(/\.[a-zA-Z_-][\w-]*/g) ?? []).length;
    const attrs = (clean.match(/\[[^\]]+\]/g) ?? []).length;
    const pseudoElements = (clean.match(/::[a-zA-Z-]+/g) ?? []).length;
    const withoutPseudoEl = clean.replace(/::[a-zA-Z-]+/g, '');
    const pseudoClasses = (withoutPseudoEl.match(/:[a-zA-Z-]+(?:\([^)]*\))?/g) ?? []).length;

    const stripped = withoutPseudoEl
        .replace(/#[a-zA-Z_-][\w-]*/g, ' ')
        .replace(/\.[a-zA-Z_-][\w-]*/g, ' ')
        .replace(/\[[^\]]+\]/g, ' ')
        .replace(/:[a-zA-Z-]+(?:\([^)]*\))?/g, ' ')
        .replace(/[>+~*,]/g, ' ')
        .trim();

    const elements = stripped ? stripped.split(/\s+/).filter((t) => /^[a-zA-Z][\w-]*$/.test(t)).length : 0;
    return [ids, classes + attrs + pseudoClasses, elements + pseudoElements];
}

export function compareSpecificity(a: SpecificityTuple, b: SpecificityTuple): number {
    if (a[0] !== b[0]) return a[0] - b[0];
    if (a[1] !== b[1]) return a[1] - b[1];
    return a[2] - b[2];
}

/**
 * Safely parses a CSS declaration block into property/value pairs without executing anything.
 */
export function parseCssDeclarations(cssText: string): ParsedDeclaration[] {
    const out: ParsedDeclaration[] = [];
    const cleaned = cssText.replace(/\/\*[\s\S]*?\*\//g, '');
    for (const part of cleaned.split(';')) {
        const idx = part.indexOf(':');
        if (idx === -1) continue;
        const property = part.slice(0, idx).trim().toLowerCase();
        let value = part.slice(idx + 1).trim();
        if (!property || !value || !/^[a-z0-9-]+$/.test(property)) continue;
        const important = /!important\s*$/i.test(value);
        if (important) {
            value = value.replace(/!important\s*$/i, '').trim();
        }
        out.push({ property, value, important });
    }
    return out;
}

/**
 * Resolves var(--cms-...) references against a map of CSS custom properties.
 */
export function resolveCssVariable(
    value: string,
    cssVars: Record<string, string>,
): CssVariableResolution {
    const trimmed = value.trim();
    const match = trimmed.match(/^var\(\s*(--[a-zA-Z0-9_-]+)\s*(?:,\s*([^)]+))?\)$/);
    if (!match) {
        return { raw: trimmed, resolved: trimmed, tokenName: null };
    }
    const tokenName = match[1];
    const fallback = match[2]?.trim() ?? trimmed;
    const resolved = cssVars[tokenName]?.trim() || fallback;
    return { raw: trimmed, resolved, tokenName };
}

export function toCssPropertyName(prop: string): string {
    const map: Record<string, string> = {
        bg_color: 'background-color',
        bg_gradient: 'background-image',
        text_color: 'color',
        font_size: 'font-size',
        font_weight: 'font-weight',
        font_family: 'font-family',
        grid_columns: 'grid-template-columns',
        grid_rows: 'grid-template-rows',
    };
    return map[prop] ?? prop.replace(/_/g, '-');
}

/**
 * Builds source-attributed cascade entries for a block, distinguishing browser-computed evidence
 * from inferred source declarations.
 */
export function buildCascadeEntries(
    block: BlockNode,
    activeBp: Breakpoint,
    activeState: StyleState,
    computedStyles: Record<string, string>,
    cssVars: Record<string, string> = {},
): CascadeEntry[] {
    const style = (block.data?.style ?? {}) as Record<string, any>;
    const bpOrder: Breakpoint[] =
        activeBp === 'mobile' ? ['base', 'tablet', 'mobile']
        : activeBp === 'tablet' ? ['base', 'tablet']
        : ['base'];

    const statesToInspect: StyleState[] = activeState === 'normal' ? ['normal'] : ['normal', activeState];
    const entries: CascadeEntry[] = [];
    const selectorBase = `[data-cms-block-id="${block.id}"]`;

    for (const bp of bpOrder) {
        for (const st of statesToInspect) {
            const map = style?.[bp]?.[st];
            if (!map || typeof map !== 'object') continue;
            for (const [prop, raw] of Object.entries(map)) {
                if (typeof raw !== 'string' || raw.trim() === '') continue;
                const cssProp = toCssPropertyName(prop);
                const resolved = resolveCssVariable(raw, cssVars);
                const selector = st === 'normal' ? selectorBase : `${selectorBase}:${st}`;
                const origin: StyleOrigin = resolved.tokenName
                    ? 'Global Design Token'
                    : st !== 'normal'
                        ? 'Pseudo-State Override'
                        : bp === 'mobile'
                            ? 'Mobile Override'
                            : bp === 'tablet'
                                ? 'Tablet Override'
                                : 'Base Block Style';

                const computedVal = computedStyles[cssProp] ?? null;
                entries.push({
                    property: prop,
                    cssProperty: cssProp,
                    value: raw.trim(),
                    resolvedValue: resolved.resolved,
                    origin,
                    selector,
                    specificity: calculateSpecificity(selector),
                    breakpoint: bp,
                    styleState: st,
                    overridden: false,
                    computedValue: computedVal,
                    verifiedByBrowser: computedVal !== null && computedVal !== '',
                });
            }
        }
    }

    // Mark earlier entries for the same cssProperty as overridden when a later (higher-cascade) entry exists
    const lastIndexByProp = new Map<string, number>();
    entries.forEach((e, idx) => lastIndexByProp.set(e.cssProperty, idx));
    entries.forEach((e, idx) => {
        if (lastIndexByProp.get(e.cssProperty) !== idx) {
            e.overridden = true;
        }
    });

    return entries;
}
