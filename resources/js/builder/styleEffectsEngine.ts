/**
 * Pure parsers & serializers for Advanced Style Inspector controls:
 * - Gradient hydration & serialization
 * - Multi-layer Box Shadow hydration & RGBA serialization
 * - CSS Filter & Backdrop-Filter (Glassmorphism) serialization
 * - Text Shadow & Clip-Path presets
 */

export interface GradientState {
    type: 'linear' | 'radial';
    angle: number;
    stops: Array<{ color: string; pos: number }>;
}

export interface ShadowLayer {
    x: number;
    y: number;
    blur: number;
    spread: number;
    color: string;
    opacity: number;
    inset: boolean;
}

export interface FilterState {
    blur: number;
    brightness: number;
    contrast: number;
    grayscale: number;
    hueRotate: number;
    invert: number;
    saturate: number;
    sepia: number;
    opacity: number;
}

export const DEFAULT_FILTERS: FilterState = {
    blur: 0,
    brightness: 100,
    contrast: 100,
    grayscale: 0,
    hueRotate: 0,
    invert: 0,
    saturate: 100,
    sepia: 0,
    opacity: 100,
};

export const BACKDROP_PRESETS = [
    { label: 'Frosted Glass', backdrop_filter: 'blur(12px) saturate(140%)', bg_color: 'rgba(255, 255, 255, 0.22)' },
    { label: 'Light Glass', backdrop_filter: 'blur(8px) brightness(110%)', bg_color: 'rgba(255, 255, 255, 0.45)' },
    { label: 'Dark Glass', backdrop_filter: 'blur(14px) contrast(110%)', bg_color: 'rgba(15, 23, 42, 0.55)' },
    { label: 'Subtle Blur', backdrop_filter: 'blur(4px)', bg_color: 'rgba(255, 255, 255, 0.12)' },
] as const;

export const CLIP_PATH_PRESETS = [
    { label: 'None', value: '' },
    { label: 'Circle', value: 'circle(50% at 50% 50%)' },
    { label: 'Ellipse', value: 'ellipse(45% 35% at 50% 50%)' },
    { label: 'Inset', value: 'inset(6% 6% 6% 6% round 16px)' },
    { label: 'Diamond', value: 'polygon(50% 0%, 100% 50%, 50% 100%, 0% 50%)' },
    { label: 'Slant', value: 'polygon(0% 0%, 100% 8%, 100% 100%, 0% 92%)' },
] as const;

export function hexToRgba(hex: string, opacity: number): string {
    const clean = hex.replace('#', '').trim();
    const full = clean.length === 3 ? clean.split('').map((c) => c + c).join('') : clean;
    if (!/^[0-9a-f]{6}$/i.test(full)) return `rgba(0, 0, 0, ${opacity})`;
    const r = parseInt(full.slice(0, 2), 16);
    const g = parseInt(full.slice(2, 4), 16);
    const b = parseInt(full.slice(4, 6), 16);
    const a = Math.round(Math.min(1, Math.max(0, opacity)) * 100) / 100;
    return `rgba(${r}, ${g}, ${b}, ${a})`;
}

export function rgbaToHexOpacity(colorStr: string): { hex: string; opacity: number } {
    const c = colorStr.trim();
    if (/^#[0-9a-f]{6}$/i.test(c)) return { hex: c.toLowerCase(), opacity: 1 };
    const m = c.match(/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([0-9.]+))?\s*\)$/i);
    if (!m) return { hex: '#000000', opacity: 0.2 };
    const toHex = (n: number) => Math.min(255, Math.max(0, n)).toString(16).padStart(2, '0');
    return {
        hex: `#${toHex(Number(m[1]))}${toHex(Number(m[2]))}${toHex(Number(m[3]))}`,
        opacity: m[4] !== undefined ? Math.min(1, Math.max(0, Number(m[4]))) : 1,
    };
}

export function parseGradient(value: string | undefined): GradientState | null {
    if (!value || typeof value !== 'string') return null;
    const trimmed = value.trim();
    const lin = trimmed.match(/^linear-gradient\(\s*(-?\d+(?:\.\d+)?)deg\s*,\s*(.+)\)$/i);
    const rad = !lin ? trimmed.match(/^radial-gradient\(\s*circle\s*,\s*(.+)\)$/i) : null;
    if (!lin && !rad) return null;

    const rawStops = (lin ? lin[2] : rad![1]).split(/\s*,\s*(?![^()]*\))/);
    const stops: Array<{ color: string; pos: number }> = [];
    for (const s of rawStops) {
        const sm = s.trim().match(/^(#[0-9a-f]{3,8}|rgba?\([^)]+\))\s+(\d+(?:\.\d+)?)%$/i);
        if (sm) stops.push({ color: sm[1], pos: Number(sm[2]) });
    }
    if (stops.length < 2) return null;
    return {
        type: lin ? 'linear' : 'radial',
        angle: lin ? Number(lin[1]) : 135,
        stops,
    };
}

export function serializeGradient(state: GradientState): string {
    const stopList = state.stops.map((s) => `${s.color} ${s.pos}%`).join(', ');
    return state.type === 'linear'
        ? `linear-gradient(${state.angle}deg, ${stopList})`
        : `radial-gradient(circle, ${stopList})`;
}

export function parseBoxShadows(value: string | undefined): ShadowLayer[] {
    if (!value || typeof value !== 'string') return [];
    const trimmed = value.trim();
    if (!trimmed || ['none', 'sm', 'md', 'lg', 'xl'].includes(trimmed) || trimmed.startsWith('var(')) {
        return [];
    }
    const parts = trimmed.split(/\s*,\s*(?![^()]*\))/);
    const layers: ShadowLayer[] = [];
    for (const p of parts) {
        const m = p.trim().match(/^(inset\s+)?(-?[0-9.]+)px\s+(-?[0-9.]+)px(?:\s+([0-9.]+)px)?(?:\s+(-?[0-9.]+)px)?\s+(#[0-9a-f]{3,8}|rgba?\([^)]+\))$/i);
        if (!m) continue;
        const { hex, opacity } = rgbaToHexOpacity(m[6]);
        layers.push({
            inset: Boolean(m[1]),
            x: Number(m[2]),
            y: Number(m[3]),
            blur: m[4] !== undefined ? Number(m[4]) : 0,
            spread: m[5] !== undefined ? Number(m[5]) : 0,
            color: hex,
            opacity,
        });
    }
    return layers;
}

export function serializeBoxShadows(layers: readonly ShadowLayer[]): string {
    return layers
        .slice(0, 5)
        .map((l) => {
            const prefix = l.inset ? 'inset ' : '';
            const col = l.opacity < 1 ? hexToRgba(l.color, l.opacity) : l.color;
            return `${prefix}${l.x}px ${l.y}px ${l.blur}px ${l.spread}px ${col}`;
        })
        .join(', ');
}

export function parseFilters(value: string | undefined): FilterState {
    const state: FilterState = { ...DEFAULT_FILTERS };
    if (!value || typeof value !== 'string') return state;
    const blur = value.match(/blur\(([0-9.]+)px\)/i);
    if (blur) state.blur = Number(blur[1]);
    const brightness = value.match(/brightness\(([0-9.]+)%\)/i);
    if (brightness) state.brightness = Number(brightness[1]);
    const contrast = value.match(/contrast\(([0-9.]+)%\)/i);
    if (contrast) state.contrast = Number(contrast[1]);
    const grayscale = value.match(/grayscale\(([0-9.]+)%\)/i);
    if (grayscale) state.grayscale = Number(grayscale[1]);
    const hue = value.match(/hue-rotate\((-?[0-9.]+)deg\)/i);
    if (hue) state.hueRotate = Number(hue[1]);
    const inv = value.match(/invert\(([0-9.]+)%\)/i);
    if (inv) state.invert = Number(inv[1]);
    const sat = value.match(/saturate\(([0-9.]+)%\)/i);
    if (sat) state.saturate = Number(sat[1]);
    const sep = value.match(/sepia\(([0-9.]+)%\)/i);
    if (sep) state.sepia = Number(sep[1]);
    const op = value.match(/opacity\(([0-9.]+)%\)/i);
    if (op) state.opacity = Number(op[1]);
    return state;
}

export function serializeFilters(s: FilterState): string {
    const parts: string[] = [];
    if (s.blur > 0) parts.push(`blur(${s.blur}px)`);
    if (s.brightness !== 100) parts.push(`brightness(${s.brightness}%)`);
    if (s.contrast !== 100) parts.push(`contrast(${s.contrast}%)`);
    if (s.grayscale > 0) parts.push(`grayscale(${s.grayscale}%)`);
    if (s.hueRotate !== 0) parts.push(`hue-rotate(${s.hueRotate}deg)`);
    if (s.invert > 0) parts.push(`invert(${s.invert}%)`);
    if (s.saturate !== 100) parts.push(`saturate(${s.saturate}%)`);
    if (s.sepia > 0) parts.push(`sepia(${s.sepia}%)`);
    if (s.opacity !== 100) parts.push(`opacity(${s.opacity}%)`);
    return parts.join(' ');
}
