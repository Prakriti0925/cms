export interface FontDefinition {
    id: string;
    label: string;
    cssValue: string;
    category: 'Sans Serif' | 'Serif' | 'Monospace' | 'Display';
    nativeWeights: number[];
    source: 'local-bundled' | 'system';
    variable: boolean;
    italic: boolean;
}

export const ALL_FONT_WEIGHTS: Array<{ value: number; label: string }> = [
    { value: 300, label: 'Light' },
    { value: 400, label: 'Normal' },
    { value: 500, label: 'Medium' },
    { value: 600, label: 'Semi Bold' },
    { value: 700, label: 'Bold' },
    { value: 800, label: 'Extra Bold' },
];

export const FONT_LIBRARY: FontDefinition[] = [
    {
        id: 'instrument-sans',
        label: 'Instrument Sans (Default)',
        cssValue: '',
        category: 'Sans Serif',
        nativeWeights: [400, 500, 600, 700],
        source: 'local-bundled',
        variable: false,
        italic: false,
    },
    {
        id: 'system-ui',
        label: 'System UI',
        cssValue: 'system-ui',
        category: 'Sans Serif',
        nativeWeights: [300, 400, 500, 600, 700, 800],
        source: 'system',
        variable: true,
        italic: true,
    },
    {
        id: 'sans-serif',
        label: 'Sans Serif',
        cssValue: 'sans-serif',
        category: 'Sans Serif',
        nativeWeights: [400, 700],
        source: 'system',
        variable: false,
        italic: true,
    },
    {
        id: 'serif',
        label: 'Classic Serif',
        cssValue: 'serif',
        category: 'Serif',
        nativeWeights: [400, 700],
        source: 'system',
        variable: false,
        italic: true,
    },
    {
        id: 'monospace',
        label: 'Monospace',
        cssValue: 'monospace',
        category: 'Monospace',
        nativeWeights: [400, 700],
        source: 'system',
        variable: false,
        italic: false,
    },
];

export function resolveFontDefinition(cssValue: string): FontDefinition {
    const normalized = cssValue.trim().toLowerCase();
    return FONT_LIBRARY.find((f) => f.cssValue.toLowerCase() === normalized) ?? FONT_LIBRARY[0];
}

export function isNativeFontWeight(cssValue: string, weight: number): boolean {
    return resolveFontDefinition(cssValue).nativeWeights.includes(weight);
}

export function nearestNativeWeight(cssValue: string, weight: number): number {
    const native = resolveFontDefinition(cssValue).nativeWeights;
    if (native.includes(weight)) return weight;
    return native.reduce((best, curr) => (Math.abs(curr - weight) < Math.abs(best - weight) ? curr : best), native[0] ?? 400);
}
