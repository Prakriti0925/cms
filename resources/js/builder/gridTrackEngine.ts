/**
 * Phase 5 — Pure CSS Grid Track & Named Area Engine.
 */

export const GRID_AREA_PRESETS = [
    { label: 'Sidebar Left', areas: '"sidebar main"' },
    { label: 'Header + 2 Col', areas: '"header header" "sidebar main"' },
    { label: 'Holy Grail', areas: '"header header header" "nav main aside" "footer footer footer"' },
] as const;

/**
 * Expand `repeat(N, track)` or space-separated tracks into an array of individual tracks.
 */
export function parseGridTracks(raw: string | undefined): string[] {
    const trimmed = (raw ?? '').trim();
    if (!trimmed) return ['1fr', '1fr'];
    const rep = trimmed.match(/^repeat\(\s*(\d+)\s*,\s*(.+)\)$/i);
    if (rep) {
        const count = Math.max(1, Math.min(6, Number(rep[1])));
        return Array.from({ length: count }, () => rep[2].trim());
    }
    const tokens = trimmed.split(/\s+(?![^(]*\))/).filter(Boolean);
    return tokens.length > 0 ? tokens.slice(0, 6) : ['1fr', '1fr'];
}

export function serializeGridTracks(tracks: readonly string[]): string {
    return tracks.filter(Boolean).slice(0, 6).join(' ');
}

export function addGridTrack(tracks: readonly string[], track = '1fr'): string[] {
    if (tracks.length >= 6) return [...tracks];
    return [...tracks, track];
}

export function removeGridTrack(tracks: readonly string[], idx: number): string[] {
    if (tracks.length <= 1 || idx < 0 || idx >= tracks.length) return [...tracks];
    return tracks.filter((_, i) => i !== idx);
}

export function updateGridTrack(tracks: readonly string[], idx: number, value: string): string[] {
    if (idx < 0 || idx >= tracks.length) return [...tracks];
    const next = [...tracks];
    next[idx] = value.trim() || '1fr';
    return next;
}

/**
 * Validate `grid-template-areas` syntax:
 * - 1 to 8 double-quoted rows
 * - Each row has identical column count (1..8)
 * - Tokens are `[a-z][a-z0-9_-]*` or `.`
 */
export function validateGridTemplateAreas(raw: string): boolean {
    const trimmed = raw.trim();
    if (!trimmed) return false;
    if (/[;{}<>`]|url\s*\(|expression\s*\(/i.test(trimmed)) return false;
    const rows = trimmed.match(/"[^"]+"/g);
    if (!rows || rows.length === 0 || rows.length > 8) return false;
    if (rows.join(' ').replace(/\s+/g, ' ') !== trimmed.replace(/\s+/g, ' ')) return false;
    let colCount = -1;
    for (const r of rows) {
        const inner = r.slice(1, -1).trim();
        const cols = inner.split(/\s+/).filter(Boolean);
        if (cols.length === 0 || cols.length > 8) return false;
        if (colCount === -1) colCount = cols.length;
        else if (cols.length !== colCount) return false;
        for (const c of cols) {
            if (c !== '.' && !/^[a-z][a-z0-9_-]*$/i.test(c)) return false;
        }
    }
    return true;
}
