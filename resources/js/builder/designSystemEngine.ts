/**
 * Phase 7 — Global Design System & Theme Manager Engine.
 * Pure theme presets (Light/Dark/Brand), validated JSON import/export, and token search.
 */

export interface DesignSystemTokens {
    colors: Record<string, string>;
    spacing: Record<string, string>;
    radii: Record<string, string>;
    shadows: Record<string, string>;
}

export interface ThemePreset {
    id: string;
    name: string;
    mode: 'light' | 'dark';
    tokens: DesignSystemTokens;
}

export const THEME_PRESETS: readonly ThemePreset[] = [
    {
        id: 'default-light',
        name: 'Default Light',
        mode: 'light',
        tokens: {
            colors: {
                primary: '#2563eb',
                secondary: '#64748b',
                accent: '#d97706',
                background: '#ffffff',
                surface: '#f8fafc',
                text: '#0f172a',
                muted: '#64748b',
                border: '#e2e8f0',
                success: '#16a34a',
                warning: '#d97706',
                danger: '#dc2626',
                info: '#0284c7',
            },
            spacing: { xs: '0.25rem', sm: '0.5rem', md: '1rem', lg: '1.5rem', xl: '2rem', '2xl': '3rem' },
            radii: { none: '0px', sm: '0.25rem', md: '0.5rem', lg: '1rem', full: '999px' },
            shadows: {
                none: 'none',
                sm: '0 1px 2px 0 rgba(0, 0, 0, 0.05)',
                md: '0 4px 6px -1px rgba(0, 0, 0, 0.1)',
                lg: '0 10px 15px -3px rgba(0, 0, 0, 0.1)',
            },
        },
    },
    {
        id: 'midnight-dark',
        name: 'Midnight Dark',
        mode: 'dark',
        tokens: {
            colors: {
                primary: '#6366f1',
                secondary: '#94a3b8',
                accent: '#f59e0b',
                background: '#090d16',
                surface: '#111827',
                text: '#f8fafc',
                muted: '#94a3b8',
                border: '#1f2937',
                success: '#22c55e',
                warning: '#f59e0b',
                danger: '#ef4444',
                info: '#38bdf8',
            },
            spacing: { xs: '0.25rem', sm: '0.5rem', md: '1rem', lg: '1.5rem', xl: '2rem', '2xl': '3rem' },
            radii: { none: '0px', sm: '0.375rem', md: '0.75rem', lg: '1.25rem', full: '999px' },
            shadows: {
                none: 'none',
                sm: '0 1px 3px 0 rgba(0, 0, 0, 0.45)',
                md: '0 6px 14px -2px rgba(0, 0, 0, 0.55)',
                lg: '0 16px 28px -4px rgba(0, 0, 0, 0.65)',
            },
        },
    },
    {
        id: 'emerald-saas',
        name: 'Emerald SaaS',
        mode: 'light',
        tokens: {
            colors: {
                primary: '#059669',
                secondary: '#475569',
                accent: '#0ea5e9',
                background: '#ffffff',
                surface: '#f0fdf4',
                text: '#064e3b',
                muted: '#64748b',
                border: '#d1fae5',
                success: '#16a34a',
                warning: '#d97706',
                danger: '#dc2626',
                info: '#0284c7',
            },
            spacing: { xs: '0.25rem', sm: '0.5rem', md: '1rem', lg: '1.5rem', xl: '2rem', '2xl': '3rem' },
            radii: { none: '0px', sm: '0.25rem', md: '0.625rem', lg: '1rem', full: '999px' },
            shadows: {
                none: 'none',
                sm: '0 1px 2px 0 rgba(6, 78, 59, 0.08)',
                md: '0 4px 8px -1px rgba(6, 78, 59, 0.12)',
                lg: '0 12px 20px -3px rgba(6, 78, 59, 0.15)',
            },
        },
    },
];

function isSafeTokenValue(v: unknown): v is string {
    if (typeof v !== 'string') return false;
    const s = v.trim();
    if (!s || s.length > 160) return false;
    return !/[;{}<>`]|url\s*\(|expression\s*\(|javascript:/i.test(s);
}

export function applyThemePreset(current: DesignSystemTokens, presetId: string): DesignSystemTokens {
    const preset = THEME_PRESETS.find((p) => p.id === presetId);
    if (!preset) return current;
    return {
        colors: { ...current.colors, ...preset.tokens.colors },
        spacing: { ...current.spacing, ...preset.tokens.spacing },
        radii: { ...current.radii, ...preset.tokens.radii },
        shadows: { ...current.shadows, ...preset.tokens.shadows },
    };
}

export function exportDesignSystemJson(tokens: DesignSystemTokens): string {
    return JSON.stringify({ version: 1, tokens }, null, 2);
}

export function importDesignSystemJson(raw: string): DesignSystemTokens | null {
    try {
        const parsed = JSON.parse(raw);
        const src = parsed?.tokens ?? parsed;
        if (!src || typeof src !== 'object') return null;
        const out: DesignSystemTokens = { colors: {}, spacing: {}, radii: {}, shadows: {} };
        for (const group of ['colors', 'spacing', 'radii', 'shadows'] as const) {
            const obj = src[group];
            if (!obj || typeof obj !== 'object' || Array.isArray(obj)) continue;
            for (const [k, v] of Object.entries(obj)) {
                if (/^[a-z0-9-]+$/i.test(k) && isSafeTokenValue(v)) {
                    out[group][k] = v.trim();
                }
            }
        }
        if (Object.keys(out.colors).length === 0 && Object.keys(out.spacing).length === 0) {
            return null;
        }
        return out;
    } catch {
        return null;
    }
}
