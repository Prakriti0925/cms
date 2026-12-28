import test from 'node:test';
import assert from 'node:assert/strict';
import { snapCoordinate } from './gridSnap.ts';

test('snaps positive, negative, and fractional coordinates across 8px, 16px, and 32px grids', () => {
    assert.equal(snapCoordinate(13, 8), 16);
    assert.equal(snapCoordinate(22, 8), 24);
    assert.equal(snapCoordinate(-13, 8), -16);
    assert.equal(snapCoordinate(19.4, 16), 16);
    assert.equal(snapCoordinate(25.2, 16), 32);
    assert.equal(snapCoordinate(49, 32), 64);
});

test('bypasses snapping when gridSize is 0 or Alt bypass is active', () => {
    assert.equal(snapCoordinate(13.4, 0), 13);
    assert.equal(snapCoordinate(13.6, 8, true), 14);
});
