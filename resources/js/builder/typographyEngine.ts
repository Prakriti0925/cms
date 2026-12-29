/**
 * Phase 4 — Advanced Typography Engine.
 * Pure parsers & serializers for multi-layer text shadows and typography presets.
 */

import { hexToRgba, rgbaToHexOpacity } from './styleEffectsEngine.ts';

export interface TextShadowLayer {
    x: number;
    y: number;
    blur: number;
    color: string;
    opacity: number;
}

export const FONT_WEIGHT_OPTIONS = [
    { value: '100', label: '100 Thin' },
    { value: '200', label: '200 Extra Light' },
    { value: '300', label: '300 Light' },
    { value: '400', label: '400 Normal' },
    { value: '500', label: '500 Medium' },
    { value: '600', label: '600 Semi Bold' },
    { value: '700', label: '700 Bold' },
    { value: '800', label: '800 Extra Bold' },
    { value: '900', label: '900 Black' },
] as const;

export function parseTextShadows(value: string | undefined): TextShadowLayer[] {
    if (!value || typeof value !== 'string') return [];
    const trimmed = value.trim();
    if (!trimmed || trimmed === 'none') return [];
    const parts = trimmed.split(/\s*,\s*(?![^()]*\))/);
    const layers: TextShadowLayer[] = [];
    for (const p of parts) {
        const m = p.trim().match(/^(-?[0-9.]+)px\s+(-?[0-9.]+)px(?:\s+([0-9.]+)px)?\s+(#[0-9a-f]{3,8}|rgba?\([^)]+\))$/i);
        if (!m) continue;
        const { hex, opacity } = rgbaToHexOpacity(m[4]);
        layers.push({
            x: Number(m[1]),
            y: Number(m[2]),
            blur: m[3] !== undefined ? Number(m[3]) : 0,
            color: hex,
            opacity,
        });
    }
    return layers;
}

export function serializeTextShadows(layers: readonly TextShadowLayer[]): string {
    return layers
        .slice(0, 5)
        .map((l) => {
            const col = l.opacity < 1 ? hexToRgba(l.color, l.opacity) : l.color;
            return `${l.x}px ${l.y}px ${l.blur}px ${col}`;
        })
        .join(', ');
}
