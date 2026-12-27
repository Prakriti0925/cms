import type { Breakpoint, StyleState } from './types';

export interface ResolvedStyleValue {
    value: string;
    source: 'own' | 'inherited' | 'none';
    inheritedFrom: Breakpoint | null;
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
