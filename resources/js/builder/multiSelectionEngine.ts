export interface MarqueeRect {
    left: number;
    top: number;
    right: number;
    bottom: number;
}

export interface SelectableBlockBox {
    id: string;
    parentId: string | null;
    rect: MarqueeRect;
}

export function rectsIntersect(a: MarqueeRect, b: MarqueeRect): boolean {
    return a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top;
}

/**
 * Resolve marquee selection while excluding nested descendants whose ancestor
 * is already in the matched set, and supporting replace, add (Shift), and toggle (Ctrl/Cmd).
 */
export function resolveMarqueeSelection(
    marquee: MarqueeRect,
    boxes: SelectableBlockBox[],
    existingIds: string[],
    mode: 'replace' | 'add' | 'toggle' = 'replace',
): string[] {
    const rawMatched = boxes.filter((b) => rectsIntersect(marquee, b.rect)).map((b) => b.id);
    const matchedSet = new Set(rawMatched);
    const parentMap = new Map(boxes.map((b) => [b.id, b.parentId]));

    // Exclude descendants when an ancestor is already selected
    const filteredMatched = rawMatched.filter((id) => {
        let cur = parentMap.get(id) ?? null;
        while (cur) {
            if (matchedSet.has(cur)) return false;
            cur = parentMap.get(cur) ?? null;
        }
        return true;
    });

    if (mode === 'replace') return filteredMatched;
    if (mode === 'add') return Array.from(new Set([...existingIds, ...filteredMatched]));

    // toggle
    const next = new Set(existingIds);
    for (const id of filteredMatched) {
        if (next.has(id)) next.delete(id);
        else next.add(id);
    }
    return Array.from(next);
}
