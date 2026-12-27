import test from 'node:test';
import assert from 'node:assert/strict';
import { computeAdjacentColumnSplit } from './columnResize.ts';

test('resizes 50/50 to 30/70 and 40/60 to 55/45 while preserving total width', () => {
    assert.deepEqual(computeAdjacentColumnSplit(50, 50, -20), { leftPct: 30, rightPct: 70 });
    assert.deepEqual(computeAdjacentColumnSplit(40, 60, 15), { leftPct: 55, rightPct: 45 });
});

test('enforces minimum and maximum column width constraints', () => {
    assert.deepEqual(computeAdjacentColumnSplit(50, 50, -45, 15), { leftPct: 15, rightPct: 85 });
    assert.deepEqual(computeAdjacentColumnSplit(50, 50, 48, 15), { leftPct: 85, rightPct: 15 });
});
