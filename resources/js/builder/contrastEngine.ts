export interface RgbaColor {
    r: number;
    g: number;
    b: number;
    a: number;
}

export interface ContrastResult {
    ratio: number;
    passesAA: boolean;
    passesAAA: boolean;
    fgHex: string;
    bgHex: string;
    suggestedFg: string | null;
}

function clampByte(n: number): number {
    return Math.max(0, Math.min(255, Math.round(n)));
}

function hslToRgb(h: number, s: number, l: number): [number, number, number] {
    const c = (1 - Math.abs(2 * l - 1)) * s;
    const x = c * (1 - Math.abs(((h / 60) % 2) - 1));
    const m = l - c / 2;
    let r = 0, g = 0, b = 0;
    if (h < 60) [r, g, b] = [c, x, 0];
    else if (h < 120) [r, g, b] = [x, c, 0];
    else if (h < 180) [r, g, b] = [0, c, x];
    else if (h < 240) [r, g, b] = [0, x, c];
    else if (h < 300) [r, g, b] = [x, 0, c];
    else [r, g, b] = [c, 0, x];
    return [clampByte((r + m) * 255), clampByte((g + m) * 255), clampByte((b + m) * 255)];
}

export function parseColor(input: string): RgbaColor | null {
    const raw = input.trim().toLowerCase();
    if (!raw) return null;
    if (raw === 'transparent') return { r: 0, g: 0, b: 0, a: 0 };

    const hex = raw.match(/^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/);
    if (hex) {
        const h = hex[1];
        if (h.length === 3) {
            return {
                r: parseInt(h[0] + h[0], 16),
                g: parseInt(h[1] + h[1], 16),
                b: parseInt(h[2] + h[2], 16),
                a: 1,
            };
        }
        return {
            r: parseInt(h.slice(0, 2), 16),
            g: parseInt(h.slice(2, 4), 16),
            b: parseInt(h.slice(4, 6), 16),
            a: h.length === 8 ? parseInt(h.slice(6, 8), 16) / 255 : 1,
        };
    }

    const rgb = raw.match(/^rgba?\(\s*([\d.]+)\s*[,\s]\s*([\d.]+)\s*[,\s]\s*([\d.]+)(?:\s*[,/]\s*([\d.]+))?\s*\)$/);
    if (rgb) {
        return {
            r: clampByte(parseFloat(rgb[1])),
            g: clampByte(parseFloat(rgb[2])),
            b: clampByte(parseFloat(rgb[3])),
            a: rgb[4] !== undefined ? Math.max(0, Math.min(1, parseFloat(rgb[4]))) : 1,
        };
    }

    const hsl = raw.match(/^hsla?\(\s*([\d.]+)(?:deg)?\s*[,\s]\s*([\d.]+)%\s*[,\s]\s*([\d.]+)%(?:\s*[,/]\s*([\d.]+))?\s*\)$/);
    if (hsl) {
        const [r, g, b] = hslToRgb(((parseFloat(hsl[1]) % 360) + 360) % 360, parseFloat(hsl[2]) / 100, parseFloat(hsl[3]) / 100);
        return {
            r,
            g,
            b,
            a: hsl[4] !== undefined ? Math.max(0, Math.min(1, parseFloat(hsl[4]))) : 1,
        };
    }

    return null;
}

export function compositeColors(fg: RgbaColor, bg: RgbaColor): RgbaColor {
    const a = fg.a + bg.a * (1 - fg.a);
    if (a <= 0) return { r: 255, g: 255, b: 255, a: 1 };
    return {
        r: clampByte((fg.r * fg.a + bg.r * bg.a * (1 - fg.a)) / a),
        g: clampByte((fg.g * fg.a + bg.g * bg.a * (1 - fg.a)) / a),
        b: clampByte((fg.b * fg.a + bg.b * bg.a * (1 - fg.a)) / a),
        a,
    };
}

export function toHex(c: RgbaColor): string {
    return '#' + [c.r, c.g, c.b].map((n) => clampByte(n).toString(16).padStart(2, '0')).join('');
}

export function relativeLuminance(c: RgbaColor): number {
    const lin = (v: number) => {
        const s = v / 255;
        return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
    };
    return 0.2126 * lin(c.r) + 0.7152 * lin(c.g) + 0.0722 * lin(c.b);
}

export function contrastRatio(fg: RgbaColor, bg: RgbaColor): number {
    const compFg = fg.a < 1 ? compositeColors(fg, bg) : fg;
    const l1 = relativeLuminance(compFg);
    const l2 = relativeLuminance(bg);
    const lighter = Math.max(l1, l2);
    const darker = Math.min(l1, l2);
    return Math.round(((lighter + 0.05) / (darker + 0.05)) * 100) / 100;
}

export function evaluateContrast(fgStr: string, bgStr: string, isLargeText = false): ContrastResult | null {
    const parsedFg = parseColor(fgStr);
    const parsedBg = parseColor(bgStr) ?? { r: 255, g: 255, b: 255, a: 1 };
    if (!parsedFg) return null;
    const opaqueBg = parsedBg.a < 1 ? compositeColors(parsedBg, { r: 255, g: 255, b: 255, a: 1 }) : parsedBg;
    const ratio = contrastRatio(parsedFg, opaqueBg);
    const aaMin = isLargeText ? 3 : 4.5;
    const aaaMin = isLargeText ? 4.5 : 7;
    const passesAA = ratio >= aaMin;
    const passesAAA = ratio >= aaaMin;

    let suggestedFg: string | null = null;
    if (!passesAA) {
        const bgLum = relativeLuminance(opaqueBg);
        suggestedFg = bgLum > 0.4 ? '#111827' : '#f8fafc';
    }

    return {
        ratio,
        passesAA,
        passesAAA,
        fgHex: toHex(parsedFg.a < 1 ? compositeColors(parsedFg, opaqueBg) : parsedFg),
        bgHex: toHex(opaqueBg),
        suggestedFg,
    };
}
