/**
 * Phase 3 — Professional Multilayer Background Designer Engine.
 * Supports solid, linear, radial, conic gradients, and validated background images.
 * CSS background order: index 0 is painted on top.
 */

import { hexToRgba } from './styleEffectsEngine.ts';

export type BackgroundLayerType = 'solid' | 'linear' | 'radial' | 'conic' | 'image';

export interface BackgroundLayer {
    id: string;
    type: BackgroundLayerType;
    enabled: boolean;
    color: string;
    opacity: number;
    angle: number;
    stops: Array<{ color: string; pos: number }>;
    imageUrl: string;
    size: 'cover' | 'contain' | 'auto';
    position: string;
    repeat: 'no-repeat' | 'repeat' | 'repeat-x' | 'repeat-y';
    blendMode: string;
}

export const BACKGROUND_PRESETS: Array<{ label: string; bg_gradient: string; bg_color?: string; background_clip?: string }> = [
    { label: 'Indigo Glow', bg_gradient: 'linear-gradient(135deg, #1e1b4b 0%, #4f46e5 55%, #06b6d4 100%)' },
    { label: 'Sunset Mesh', bg_gradient: 'radial-gradient(circle, #f43f5e 0%, #312e81 100%), linear-gradient(135deg, #111827 0%, #312e81 100%)' },
    { label: 'Conic Prism', bg_gradient: 'conic-gradient(from 45deg, #4f46e5 0%, #06b6d4 35%, #ec4899 70%, #4f46e5 100%)' },
    { label: 'Soft Mist', bg_gradient: 'radial-gradient(circle, #f8fafc 0%, #e2e8f0 100%)' },
];

export function createDefaultLayer(type: BackgroundLayerType, id: string): BackgroundLayer {
    return {
        id,
        type,
        enabled: true,
        color: '#4f46e5',
        opacity: 0.4,
        angle: 135,
        stops: [
            { color: '#111827', pos: 0 },
            { color: '#4f46e5', pos: 100 },
        ],
        imageUrl: '',
        size: 'cover',
        position: 'center',
        repeat: 'no-repeat',
        blendMode: 'normal',
    };
}

export function isSafeBgImageUrl(url: string): boolean {
    const u = url.trim();
    if (!u) return false;
    if (/javascript:|data:|expression\s*\(|[;{}<>`]/i.test(u)) return false;
    return /^\/[a-zA-Z0-9._/-]+$/.test(u);
}

export function serializeSingleBackgroundLayer(layer: BackgroundLayer): string | null {
    if (!layer.enabled) return null;
    if (layer.type === 'solid') {
        const c = hexToRgba(layer.color, layer.opacity);
        return `linear-gradient(0deg, ${c} 0%, ${c} 100%)`;
    }
    if (layer.type === 'linear') {
        const s = layer.stops.map((st) => `${st.color} ${st.pos}%`).join(', ');
        return `linear-gradient(${layer.angle}deg, ${s})`;
    }
    if (layer.type === 'radial') {
        const s = layer.stops.map((st) => `${st.color} ${st.pos}%`).join(', ');
        return `radial-gradient(circle, ${s})`;
    }
    if (layer.type === 'conic') {
        const s = layer.stops.map((st) => `${st.color} ${st.pos}%`).join(', ');
        return `conic-gradient(from ${layer.angle}deg, ${s})`;
    }
    if (layer.type === 'image') {
        if (!isSafeBgImageUrl(layer.imageUrl)) return null;
        return `url("${layer.imageUrl.trim()}")`;
    }
    return null;
}

/**
 * Serialize enabled background layers into comma-separated CSS `bg_gradient` string.
 * Index 0 is painted on top per CSS Backgrounds specification.
 */
export function serializeBackgroundLayers(layers: readonly BackgroundLayer[]): string {
    return layers
        .slice(0, 6)
        .map(serializeSingleBackgroundLayer)
        .filter((v): v is string => Boolean(v))
        .join(', ');
}

/**
 * Hydrate layers from a CSS `bg_gradient` string.
 */
export function parseBackgroundLayers(cssValue: string | undefined): BackgroundLayer[] {
    if (!cssValue || typeof cssValue !== 'string' || !cssValue.trim()) return [];
    const parts = cssValue.trim().split(/\s*,\s*(?![^()]*\))/);
    const out: BackgroundLayer[] = [];

    parts.forEach((raw, idx) => {
        const p = raw.trim();
        const base = createDefaultLayer('linear', `bg-${idx + 1}`);
        const lin = p.match(/^linear-gradient\(\s*(-?\d+(?:\.\d+)?)deg\s*,\s*(.+)\)$/i);
        const rad = !lin ? p.match(/^radial-gradient\(\s*[^,]+,\s*(.+)\)$/i) : null;
        const con = !lin && !rad ? p.match(/^conic-gradient\(\s*(?:from\s+(-?\d+(?:\.\d+)?)deg\s*,\s*)?(.+)\)$/i) : null;
        const img = !lin && !rad && !con ? p.match(/^url\(['"]?([^'")]+)['"]?\)$/i) : null;

        if (img) {
            base.type = 'image';
            base.imageUrl = img[1];
            out.push(base);
            return;
        }
        const rawStops = lin ? lin[2] : rad ? rad[1] : con ? con[2] : null;
        if (!rawStops) return;
        const stops: Array<{ color: string; pos: number }> = [];
        for (const s of rawStops.split(/\s*,\s*(?![^()]*\))/)) {
            const sm = s.trim().match(/^(#[0-9a-f]{3,8}|rgba?\([^)]+\))\s+(\d+(?:\.\d+)?)%$/i);
            if (sm) stops.push({ color: sm[1], pos: Number(sm[2]) });
        }
        if (stops.length < 2) return;
        base.type = lin ? 'linear' : rad ? 'radial' : 'conic';
        base.angle = lin ? Number(lin[1]) : con && con[1] ? Number(con[1]) : 135;
        base.stops = stops;
        out.push(base);
    });

    return out;
}

export function reorderBackgroundLayers(layers: readonly BackgroundLayer[], fromIdx: number, toIdx: number): BackgroundLayer[] {
    if (fromIdx < 0 || toIdx < 0 || fromIdx >= layers.length || toIdx >= layers.length || fromIdx === toIdx) {
        return [...layers];
    }
    const next = [...layers];
    const [moved] = next.splice(fromIdx, 1);
    next.splice(toIdx, 0, moved);
    return next;
}

export function duplicateBackgroundLayer(layers: readonly BackgroundLayer[], idx: number, newId: string): BackgroundLayer[] {
    if (idx < 0 || idx >= layers.length || layers.length >= 6) return [...layers];
    const copy: BackgroundLayer = JSON.parse(JSON.stringify(layers[idx]));
    copy.id = newId;
    const next = [...layers];
    next.splice(idx + 1, 0, copy);
    return next;
}

export function removeBackgroundLayer(layers: readonly BackgroundLayer[], idx: number): BackgroundLayer[] {
    if (idx < 0 || idx >= layers.length) return [...layers];
    return layers.filter((_, i) => i !== idx);
}
