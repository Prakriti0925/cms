import test from 'node:test';
import assert from 'node:assert/strict';
import { computeResizeGeometry } from './resizeEngine.ts';

test('computes all 8 resize directions accurately with 8px snap', () => {
    assert.deepEqual(computeResizeGeometry('e', 400, 200, 40, 0), { width: 440, height: null });
    assert.deepEqual(computeResizeGeometry('w', 400, 200, 40, 0), { width: 360, height: null });
    assert.deepEqual(computeResizeGeometry('s', 400, 200, 0, 32), { width: null, height: 232 });
    assert.deepEqual(computeResizeGeometry('n', 400, 200, 0, 32), { width: null, height: 168 });
    assert.deepEqual(computeResizeGeometry('se', 400, 200, 40, 32), { width: 440, height: 232 });
    assert.deepEqual(computeResizeGeometry('sw', 400, 200, 40, 32), { width: 360, height: 232 });
    assert.deepEqual(computeResizeGeometry('ne', 400, 200, 40, 32), { width: 440, height: 168 });
    assert.deepEqual(computeResizeGeometry('nw', 400, 200, 40, 32), { width: 360, height: 168 });
});

test('enforces min/max constraints and proportional aspect-ratio lock', () => {
    assert.deepEqual(
        computeResizeGeometry('e', 100, 100, -500, 0, { minW: 40 }),
        { width: 40, height: null },
    );
    assert.deepEqual(
        computeResizeGeometry('s', 100, 100, 0, 900, { maxH: 500 }),
        { width: null, height: 500 },
    );
    assert.deepEqual(
        computeResizeGeometry('se', 400, 200, 80, 10, { lockAspect: true }),
        { width: 480, height: 240 },
    );
    assert.deepEqual(
        computeResizeGeometry('e', 400, 200, 40, 0, { fromCenter: true }),
        { width: 480, height: null },
    );
    assert.deepEqual(
        computeResizeGeometry('se', 400, 200, 40, 10, { fromCenter: true, lockAspect: true }),
        { width: 480, height: 240 },
    );
});
