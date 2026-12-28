import test from 'node:test';
import assert from 'node:assert/strict';
import {
    normalizeRectForViewport,
    computePrecisionAlign,
    computePrecisionDistribute,
} from './precisionLayoutEngine.ts';

test('normalizeRectForViewport accounts for zoom and pan', () => {
    const r = normalizeRectForViewport({ id: 'a', left: 250, top: 150, width: 200, height: 100 }, 2, 50, 50);
    assert.equal(r.left, 100);
    assert.equal(r.top, 50);
    assert.equal(r.width, 100);
    assert.equal(r.height, 50);
});

test('computePrecisionAlign aligns to selection, parent, and canvas', () => {
    const items = [
        { id: 'a', left: 20, top: 10, width: 80, height: 40 },
        { id: 'b', left: 140, top: 60, width: 120, height: 80 },
    ];
    const selCenter = computePrecisionAlign(items, 'center', 'selection');
    // selection bounds: left=20, right=260 => center=140
    assert.equal(selCenter[0].nextLeft, 100);
    assert.equal(selCenter[1].nextLeft, 80);

    const canvasRight = computePrecisionAlign(items, 'right', 'canvas', { left: 0, top: 0, width: 1000, height: 800 });
    assert.equal(canvasRight[0].nextLeft, 920);
    assert.equal(canvasRight[1].nextLeft, 880);
});

test('computePrecisionDistribute achieves <1px equal gaps across 3, 5, and 10 unevenly sized blocks', () => {
    for (const count of [3, 5, 10]) {
        const items = Array.from({ length: count }, (_, i) => ({
            id: `blk-${i}`,
            left: i * 110 + (i % 2) * 17,
            top: 40,
            width: 40 + (i % 4) * 18,
            height: 50 + (i % 3) * 15,
        }));
        const res = computePrecisionDistribute(items, 'horizontal', 'equal_gaps');
        const gaps = [];
        for (let i = 0; i < res.length - 1; i++) {
            const gap = res[i + 1].nextLeft - (res[i].nextLeft + items[i].width);
            gaps.push(gap);
        }
        const maxDiff = Math.max(...gaps) - Math.min(...gaps);
        assert.ok(maxDiff <= 0.5, `Expected equal gaps within 0.5px for ${count} blocks, got diff ${maxDiff}`);
    }
});

test('computePrecisionDistribute supports equal_centers vertically', () => {
    const items = [
        { id: 'a', left: 0, top: 0, width: 100, height: 40 },
        { id: 'b', left: 0, top: 80, width: 100, height: 100 },
        { id: 'c', left: 0, top: 300, width: 100, height: 60 },
    ];
    const res = computePrecisionDistribute(items, 'vertical', 'equal_centers');
    const c0 = res[0].nextTop + 20;
    const c1 = res[1].nextTop + 50;
    const c2 = res[2].nextTop + 30;
    assert.ok(Math.abs((c1 - c0) - (c2 - c1)) < 0.2);
});
