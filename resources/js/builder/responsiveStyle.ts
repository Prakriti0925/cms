import type { Breakpoint, StyleState, Viewport } from './types';

export interface ResolvedStyleValue {
    value: string;
    source: 'own' | 'inherited' | 'none';
    inheritedFrom: Breakpoint | null;
}

export interface DevicePreset {
    id: 'desktop' | 'laptop' | 'tablet' | 'mobile' | 'small-mobile' | 'custom';
    label: string;
    width: number;
    height: number;
    viewport: Viewport;
}

export const DEVICE_PRESETS: DevicePreset[] = [
    { id: 'desktop', label: 'Desktop', width: 1440, height: 900, viewport: 'desktop' },
    { id: 'laptop', label: 'Laptop', width: 1280, height: 800, viewport: 'desktop' },
    { id: 'tablet', label: 'Tablet', width: 768, height: 1024, viewport: 'tablet' },
    { id: 'mobile', label: 'Mobile', width: 390, height: 844, viewport: 'mobile' },
    { id: 'small-mobile', label: 'Small Mobile', width: 320, height: 568, viewport: 'mobile' },
];

export function viewportForWidth(width: number): Viewport {
    if (width <= 640) return 'mobile';
    if (width <= 1024) return 'tablet';
    return 'desktop';
}

/**
 * Canonical responsive inheritance resolver:
 * mobile -> tablet -> base (desktop)
 * tablet -> base (desktop)
 * base -> own
 */
export function resolveStyleValue(
    styleObj: Record<string, any> | undefined | null,
    prop: string,
    bp: Breakpoint,
    st: StyleState = 'normal',
): ResolvedStyleValue {
    const read = (b: Breakpoint): string => {
        const raw = styleObj?.[b]?.[st]?.[prop];
        return typeof raw === 'string' ? raw.trim() : '';
    };

    const own = read(bp);
    if (own !== '') {
        return { value: own, source: 'own', inheritedFrom: null };
    }

    if (bp === 'mobile') {
        const fromTablet = read('tablet');
        if (fromTablet !== '') {
            return { value: fromTablet, source: 'inherited', inheritedFrom: 'tablet' };
        }
        const fromBase = read('base');
        if (fromBase !== '') {
            return { value: fromBase, source: 'inherited', inheritedFrom: 'base' };
        }
    } else if (bp === 'tablet') {
        const fromBase = read('base');
        if (fromBase !== '') {
            return { value: fromBase, source: 'inherited', inheritedFrom: 'base' };
        }
    }

    return { value: '', source: 'none', inheritedFrom: null };
}

/**
 * Returns the list of property names explicitly overridden on the given breakpoint & state.
 */
export function getBreakpointOverrides(
    styleObj: Record<string, any> | undefined | null,
    bp: Breakpoint,
    st: StyleState = 'normal',
): string[] {
    const map = styleObj?.[bp]?.[st];
    if (!map || typeof map !== 'object') return [];
    return Object.entries(map)
        .filter(([, v]) => typeof v === 'string' && v.trim() !== '')
        .map(([k]) => k);
}

/**
 * Pure helper to copy styles from one breakpoint to another, skipping redundant values
 * that already match the target's inherited value to avoid duplicate CSS declarations.
 */
export function copyBreakpointStylesMap(
    styleObj: Record<string, any> | undefined | null,
    fromBp: Breakpoint,
    toBp: Breakpoint,
    st: StyleState = 'normal',
): Record<string, string> {
    if (fromBp === toBp) return {};
    const src = styleObj?.[fromBp]?.[st];
    if (!src || typeof src !== 'object') return {};

    const result: Record<string, string> = {};
    for (const [prop, raw] of Object.entries(src)) {
        if (typeof raw !== 'string' || raw.trim() === '') continue;
        const val = raw.trim();
        result[prop] = val;
    }
    return result;
}

export interface BreakpointComparisonRow {
    prop: string;
    base: ResolvedStyleValue;
    tablet: ResolvedStyleValue;
    mobile: ResolvedStyleValue;
}

/**
 * Compares all styled properties across base, tablet, and mobile for a given state.
 */
export function compareBreakpointStyles(
    styleObj: Record<string, any> | undefined | null,
    st: StyleState = 'normal',
): BreakpointComparisonRow[] {
    const props = new Set<string>();
    for (const bp of ['base', 'tablet', 'mobile'] as Breakpoint[]) {
        for (const k of getBreakpointOverrides(styleObj, bp, st)) {
            props.add(k);
        }
    }
    return Array.from(props)
        .sort()
        .map((prop) => ({
            prop,
            base: resolveStyleValue(styleObj, prop, 'base', st),
            tablet: resolveStyleValue(styleObj, prop, 'tablet', st),
            mobile: resolveStyleValue(styleObj, prop, 'mobile', st),
        }));
}
