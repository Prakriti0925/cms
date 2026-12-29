import type { BlockNode, Breakpoint, StyleState } from './types';

export type PresetCategory =
    | 'Buttons'
    | 'Cards'
    | 'Containers'
    | 'Headings'
    | 'Text'
    | 'Images'
    | 'Hero'
    | 'Forms';

export type PresetScope = 'global' | 'component' | 'local';

export interface DesignPreset {
    id: string;
    db_id?: number;
    name: string;
    category: PresetCategory;
    scope: PresetScope;
    visibility?: 'personal' | 'shared';
    description: string;
    previewBg: string;
    previewFg: string;
    custom?: boolean;
    style: Partial<Record<Breakpoint, Partial<Record<StyleState, Record<string, string>>>>>;
}

const UNSAFE_CSS_RE = /(javascript:|expression\s*\(|@import|<\/?script|url\(\s*['"]?\s*https?:)/i;

export function isSafeStyleValue(val: string): boolean {
    if (typeof val !== 'string') return false;
    const t = val.trim();
    if (!t || t.length > 500) return false;
    if (t.includes(';') || t.includes('{') || t.includes('}')) return false;
    return !UNSAFE_CSS_RE.test(t);
}

export const CURATED_DESIGN_PRESETS: DesignPreset[] = [
    {
        id: 'preset-btn-saas',
        name: 'SaaS Primary Button',
        category: 'Buttons',
        scope: 'global',
        description: 'High-contrast primary button with hover lift',
        previewBg: '#4f46e5',
        previewFg: '#ffffff',
        style: {
            base: {
                normal: {
                    bg_color: 'var(--cms-color-primary)',
                    text_color: '#ffffff',
                    padding: '12px 24px',
                    border_radius: '8px',
                    font_weight: '600',
                    box_shadow: '0 4px 12px rgba(79, 70, 229, 0.25)',
                },
                hover: {
                    bg_color: '#4338ca',
                    transform: 'translateY(-1px)',
                },
            },
            mobile: {
                normal: { padding: '10px 18px', width: '100%' },
            },
        },
    },
    {
        id: 'preset-card-elevated',
        name: 'Elevated Feature Card',
        category: 'Cards',
        scope: 'component',
        description: 'Clean white surface with subtle border and hover shadow',
        previewBg: '#ffffff',
        previewFg: '#0f172a',
        style: {
            base: {
                normal: {
                    bg_color: 'var(--cms-color-surface)',
                    padding: '28px',
                    border_radius: '14px',
                    border_width: '1px',
                    border_style: 'solid',
                    border_color: 'var(--cms-color-border)',
                    box_shadow: '0 8px 24px rgba(15, 23, 42, 0.06)',
                },
                hover: {
                    box_shadow: '0 14px 32px rgba(15, 23, 42, 0.12)',
                },
            },
            mobile: {
                normal: { padding: '18px' },
            },
        },
    },
    {
        id: 'preset-container-glass',
        name: 'Glassmorphism Container',
        category: 'Containers',
        scope: 'global',
        description: 'Frosted translucent container for modern sections',
        previewBg: '#e2e8f0',
        previewFg: '#0f172a',
        style: {
            base: {
                normal: {
                    bg_color: 'rgba(255, 255, 255, 0.72)',
                    backdrop_filter: 'blur(12px)',
                    padding: '32px',
                    border_radius: '16px',
                    border_width: '1px',
                    border_style: 'solid',
                    border_color: 'rgba(255, 255, 255, 0.45)',
                },
            },
            mobile: { normal: { padding: '20px' } },
        },
    },
    {
        id: 'preset-heading-display',
        name: 'Editorial Display Heading',
        category: 'Headings',
        scope: 'global',
        description: 'Fluid display typography with tight tracking',
        previewBg: '#ffffff',
        previewFg: '#111827',
        style: {
            base: {
                normal: {
                    font_size: 'clamp(2rem, 4vw, 3.5rem)',
                    font_weight: '800',
                    line_height: '1.1',
                    letter_spacing: '-0.03em',
                    text_color: 'var(--cms-color-text)',
                },
            },
            mobile: {
                normal: { font_size: '2rem' },
            },
        },
    },
    {
        id: 'preset-text-lead',
        name: 'Lead Body Paragraph',
        category: 'Text',
        scope: 'global',
        description: 'Readable lead copy with balanced line height',
        previewBg: '#ffffff',
        previewFg: '#475569',
        style: {
            base: {
                normal: {
                    font_size: '1.125rem',
                    line_height: '1.7',
                    text_color: 'var(--cms-color-text-muted)',
                    max_width: '65ch',
                },
            },
            mobile: { normal: { font_size: '1rem' } },
        },
    },
    {
        id: 'preset-image-framed',
        name: 'Rounded Framed Image',
        category: 'Images',
        scope: 'component',
        description: 'Crisp rounded image with subtle elevation',
        previewBg: '#f1f5f9',
        previewFg: '#334155',
        style: {
            base: {
                normal: {
                    border_radius: '12px',
                    box_shadow: '0 12px 28px rgba(15, 23, 42, 0.12)',
                    overflow: 'hidden',
                },
            },
        },
    },
    {
        id: 'preset-hero-gradient',
        name: 'Dark SaaS Hero Section',
        category: 'Hero',
        scope: 'global',
        description: 'Deep gradient hero with generous responsive padding',
        previewBg: '#0f172a',
        previewFg: '#f8fafc',
        style: {
            base: {
                normal: {
                    bg_gradient: 'linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%)',
                    text_color: '#f8fafc',
                    padding: '96px 32px',
                    border_radius: '20px',
                },
            },
            mobile: {
                normal: { padding: '48px 18px' },
            },
        },
    },
    {
        id: 'preset-form-card',
        name: 'Clean Form Surface',
        category: 'Forms',
        scope: 'component',
        description: 'Structured form wrapper with focus-friendly contrast',
        previewBg: '#f8fafc',
        previewFg: '#0f172a',
        style: {
            base: {
                normal: {
                    bg_color: 'var(--cms-color-surface)',
                    padding: '24px',
                    border_radius: '12px',
                    border_width: '1px',
                    border_style: 'solid',
                    border_color: 'var(--cms-color-border)',
                },
            },
            mobile: { normal: { padding: '16px' } },
        },
    },
];

export function createPresetFromBlock(
    block: BlockNode,
    name: string,
    category: PresetCategory,
    scope: PresetScope = 'local',
): DesignPreset {
    const style = JSON.parse(JSON.stringify((block.data?.style ?? {}) as Record<string, any>));
    return {
        id: `custom-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
        name: name.trim() || 'Custom Preset',
        category,
        scope,
        description: `Saved from ${block.type} block`,
        previewBg: style?.base?.normal?.bg_color || '#f8fafc',
        previewFg: style?.base?.normal?.text_color || '#0f172a',
        custom: true,
        style,
    };
}

/**
 * Merges preset styles into a block's canonical style object.
 * When preserveLocal is true (default for global/component updates), existing local overrides are preserved.
 */
export function applyPresetToBlockStyle(
    currentStyle: Record<string, any> | undefined | null,
    preset: DesignPreset,
    preserveLocal = false,
): Record<string, any> {
    const next = JSON.parse(JSON.stringify(currentStyle && typeof currentStyle === 'object' ? currentStyle : {}));
    for (const [bp, states] of Object.entries(preset.style ?? {})) {
        if (!states || typeof states !== 'object') continue;
        next[bp] = next[bp] && typeof next[bp] === 'object' ? next[bp] : {};
        for (const [st, props] of Object.entries(states)) {
            if (!props || typeof props !== 'object') continue;
            next[bp][st] = next[bp][st] && typeof next[bp][st] === 'object' ? next[bp][st] : {};
            for (const [k, v] of Object.entries(props)) {
                if (!isSafeStyleValue(v)) continue;
                if (preserveLocal && typeof next[bp][st][k] === 'string' && next[bp][st][k].trim() !== '') {
                    continue;
                }
                next[bp][st][k] = v;
            }
        }
    }
    return next;
}

export function duplicatePreset(preset: DesignPreset): DesignPreset {
    return {
        ...JSON.parse(JSON.stringify(preset)),
        id: `custom-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
        name: `${preset.name} (Copy)`,
        custom: true,
    };
}

export function exportPresetsJson(presets: DesignPreset[]): string {
    return JSON.stringify({ version: 1, presets }, null, 2);
}

export function importPresetsJson(raw: string): { ok: true; presets: DesignPreset[] } | { ok: false; error: string } {
    if (!raw || raw.length > 100_000) {
        return { ok: false, error: 'Preset JSON is empty or exceeds 100KB limit.' };
    }
    let parsed: any;
    try {
        parsed = JSON.parse(raw);
    } catch {
        return { ok: false, error: 'Invalid JSON syntax.' };
    }
    const list = Array.isArray(parsed) ? parsed : Array.isArray(parsed?.presets) ? parsed.presets : null;
    if (!list) return { ok: false, error: 'Expected a JSON array or { presets: [...] } object.' };

    const validated: DesignPreset[] = [];
    for (const item of list) {
        if (!item || typeof item !== 'object' || typeof item.name !== 'string' || !item.style || typeof item.style !== 'object') {
            return { ok: false, error: 'Malformed preset entry.' };
        }
        // Validate every style declaration for CSS injection
        for (const states of Object.values(item.style as Record<string, any>)) {
            if (!states || typeof states !== 'object') continue;
            for (const props of Object.values(states as Record<string, any>)) {
                if (!props || typeof props !== 'object') continue;
                for (const val of Object.values(props as Record<string, any>)) {
                    if (typeof val !== 'string' || !isSafeStyleValue(val)) {
                        return { ok: false, error: 'Rejected unsafe CSS value in imported preset.' };
                    }
                }
            }
        }
        validated.push({
            id: typeof item.id === 'string' && item.id.trim() ? item.id.trim() : `import-${Date.now()}-${validated.length}`,
            name: item.name.trim().slice(0, 80),
            category: item.category ?? 'Cards',
            scope: item.scope === 'global' || item.scope === 'component' || item.scope === 'local' ? item.scope : 'local',
            description: typeof item.description === 'string' ? item.description.slice(0, 160) : '',
            previewBg: typeof item.previewBg === 'string' && isSafeStyleValue(item.previewBg) ? item.previewBg : '#f8fafc',
            previewFg: typeof item.previewFg === 'string' && isSafeStyleValue(item.previewFg) ? item.previewFg : '#0f172a',
            custom: true,
            style: item.style,
        });
    }
    return { ok: true, presets: validated };
}
