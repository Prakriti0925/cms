export interface RectBox {
    left: number;
    top: number;
    width: number;
    height: number;
}

export interface AlignmentGuide {
    axis: 'x' | 'y';
    position: number;
    kind: 'edge' | 'center' | 'spacing';
    label?: string;
}

export interface SmartAlignmentResult {
    guides: AlignmentGuide[];
    snappedX: number | null;
    snappedY: number | null;
}

/**
 * Pure smart alignment & equal-spacing detector for canvas dragging and resizing.
 */
export function computeSmartAlignment(
    moving: RectBox,
    targets: RectBox[],
    tolerance = 6,
    snapEnabled = true,
): SmartAlignmentResult {
    if (!snapEnabled || targets.length === 0) {
        return { guides: [], snappedX: null, snappedY: null };
    }

    const guides: AlignmentGuide[] = [];
    const seenX = new Set<number>();
    const seenY = new Set<number>();
    let snappedX: number | null = null;
    let snappedY: number | null = null;

    const mLeft = moving.left;
    const mRight = moving.left + moving.width;
    const mCenterX = moving.left + moving.width / 2;
    const mTop = moving.top;
    const mBottom = moving.top + moving.height;
    const mCenterY = moving.top + moving.height / 2;

    const addGuide = (axis: 'x' | 'y', pos: number, kind: 'edge' | 'center' | 'spacing', label?: string) => {
        const rounded = Math.round(pos);
        const set = axis === 'x' ? seenX : seenY;
        if (set.has(rounded)) return;
        set.add(rounded);
        guides.push({ axis, position: rounded, kind, label });
    };

    for (const t of targets) {
        const tLeft = t.left;
        const tRight = t.left + t.width;
        const tCenterX = t.left + t.width / 2;
        const tTop = t.top;
        const tBottom = t.top + t.height;
        const tCenterY = t.top + t.height / 2;

        // Vertical guides (X axis)
        for (const [mVal, offset] of [[mLeft, 0], [mRight, -moving.width], [mCenterX, -moving.width / 2]] as const) {
            for (const [tVal, kind] of [[tLeft, 'edge'], [tRight, 'edge'], [tCenterX, 'center']] as const) {
                if (Math.abs(mVal - tVal) <= tolerance) {
                    addGuide('x', tVal, kind);
                    if (snappedX === null) snappedX = Math.round(tVal + offset);
                }
            }
        }

        // Horizontal guides (Y axis)
        for (const [mVal, offset] of [[mTop, 0], [mBottom, -moving.height], [mCenterY, -moving.height / 2]] as const) {
            for (const [tVal, kind] of [[tTop, 'edge'], [tBottom, 'edge'], [tCenterY, 'center']] as const) {
                if (Math.abs(mVal - tVal) <= tolerance) {
                    addGuide('y', tVal, kind);
                    if (snappedY === null) snappedY = Math.round(tVal + offset);
                }
            }
        }
    }

    // Equal vertical spacing detection between 2+ stacked siblings
    if (targets.length >= 2) {
        const sortedY = [...targets].sort((a, b) => a.top - b.top);
        const refGap = Math.round(sortedY[1].top - (sortedY[0].top + sortedY[0].height));
        if (refGap > 0) {
            const last = sortedY[sortedY.length - 1];
            const movingGap = Math.round(mTop - (last.top + last.height));
            if (Math.abs(movingGap - refGap) <= tolerance) {
                addGuide('y', last.top + last.height + refGap / 2, 'spacing', `${refGap}px`);
                if (snappedY === null) snappedY = Math.round(last.top + last.height + refGap);
            }
        }
    }

    // Equal horizontal spacing detection between 2+ side-by-side siblings
    if (targets.length >= 2) {
        const sortedX = [...targets].sort((a, b) => a.left - b.left);
        const refGapX = Math.round(sortedX[1].left - (sortedX[0].left + sortedX[0].width));
        if (refGapX > 0) {
            const lastX = sortedX[sortedX.length - 1];
            const movingGapX = Math.round(mLeft - (lastX.left + lastX.width));
            if (Math.abs(movingGapX - refGapX) <= tolerance) {
                addGuide('x', lastX.left + lastX.width + refGapX / 2, 'spacing', `${refGapX}px`);
                if (snappedX === null) snappedX = Math.round(lastX.left + lastX.width + refGapX);
            }
        }
    }

    return { guides, snappedX, snappedY };
}
