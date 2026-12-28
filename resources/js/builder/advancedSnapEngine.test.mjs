import test from 'node:test';
import assert from 'node:assert/strict';
import {
    clampSnapThreshold,
    buildSnapCache,
    computeAdvancedSnap,
} from './advancedSnapEngine.ts';

test('clampSnapThreshold enforces 2px to 20px configurable range', () => {
    assert.equal(clampSnapThreshold(0), 2);
    assert.equal(clampSnapThreshold(50), 20);
    assert.equal(clampSnapThreshold(8), 8);
});

test('snaps to canvas center, sibling edges, and column/row boundaries', () => {
    const cache = buildSnapCache(
        { left: 0, top: 0, width: 1000, height: 800 },
        { left: 50, top: 50, width: 900, height: 700 },
        [{ id: 's1', left: 200, top: 100, width: 120, height: 80 }],
        8,
        [320],
        [240],
    );

    // Snap left edge to sibling right edge (320)
    const res = computeAdvancedSnap({ left: 323, top: 102, width: 100, height: 60 }, cache, { threshold: 6 });
    assert.equal(res.snappedLeft, 320);
    assert.equal(res.snappedTop, 100);
    assert.ok(res.guides.some((g) => g.axis === 'x' && g.pos === 320));
});

test('accounts for canvas zoom when calculating snap distances', () => {
    const cache = buildSnapCache({ left: 0, top: 0, width: 1000, height: 800 }, null, [], 0);
    // At 200% zoom with 6px screen threshold, effective canvas threshold is 3px: 504px (diff 4) should NOT snap to 500
    const zoomed = computeAdvancedSnap({ left: 454, top: 100, width: 100, height: 50 }, cache, { threshold: 6, zoom: 2 });
    assert.equal(zoomed.snappedLeft, 454);
    // At 50% zoom with 6px screen threshold, effective canvas threshold is 12px: 458px (center 508, diff 8) snaps to 500
    const zoomedOut = computeAdvancedSnap({ left: 458, top: 100, width: 100, height: 50 }, cache, { threshold: 6, zoom: 0.5 });
    assert.equal(zoomedOut.snappedLeft, 450);
});

test('Alt disables snapping and Shift constrains movement axis', () => {
    const cache = buildSnapCache({ left: 0, top: 0, width: 1000, height: 800 }, null, [], 8);
    const altRes = computeAdvancedSnap({ left: 453, top: 103, width: 100, height: 50 }, cache, { altKey: true });
    assert.equal(altRes.snappedLeft, 453);
    assert.equal(altRes.guides.length, 0);

    const shiftRes = computeAdvancedSnap({ left: 260, top: 112, width: 100, height: 50 }, cache, {
        shiftKey: true,
        altKey: true,
        originLeft: 200,
        originTop: 100,
    });
    assert.equal(shiftRes.snappedLeft, 260);
    assert.equal(shiftRes.snappedTop, 100);
});

test('detects equal spacing between uneven siblings', () => {
    const cache = buildSnapCache(
        { left: 0, top: 0, width: 1000, height: 800 },
        null,
        [
            { id: 'leftSib', left: 100, top: 100, width: 80, height: 60 },
            { id: 'rightSib', left: 360, top: 100, width: 140, height: 60 },
        ],
        0,
    );
    // Moving block width 100 placed at left=220 => left gap = 40px, right gap = 40px
    const res = computeAdvancedSnap({ left: 220, top: 100, width: 100, height: 60 }, cache, { threshold: 4 });
    assert.equal(res.distances.length, 2);
    assert.equal(res.distances[0].px, 40);
    assert.equal(res.distances[1].px, 40);
    assert.equal(res.distances[0].equal, true);
    assert.equal(res.distances[1].equal, true);
});
