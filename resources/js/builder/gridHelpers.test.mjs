import test from 'node:test';
import assert from 'node:assert/strict';
import { adjustRepeatTrackCount, buildGridSpan } from './gridHelpers.ts';

test('adjustRepeatTrackCount clamps columns (1-6) and rows (1-12)', () => {
    assert.equal(adjustRepeatTrackCount('repeat(2, minmax(0, 1fr))', 2, 1, 6), 'repeat(4, minmax(0, 1fr))');
    assert.equal(adjustRepeatTrackCount('repeat(6, minmax(0, 1fr))', 1, 1, 6), 'repeat(6, minmax(0, 1fr))');
    assert.equal(adjustRepeatTrackCount('repeat(1, minmax(0, 1fr))', -1, 1, 6), 'repeat(1, minmax(0, 1fr))');
    assert.equal(adjustRepeatTrackCount('repeat(2, auto)', 3, 1, 12, 'auto'), 'repeat(5, auto)');
    assert.equal(adjustRepeatTrackCount('repeat(12, auto)', 2, 1, 12, 'auto'), 'repeat(12, auto)');
});

test('buildGridSpan generates valid allowlisted CSS grid spans', () => {
    assert.equal(buildGridSpan('auto'), 'auto');
    assert.equal(buildGridSpan('full'), '1 / -1');
    assert.equal(buildGridSpan(2), 'span 2');
    assert.equal(buildGridSpan(99), 'span 6');
});
