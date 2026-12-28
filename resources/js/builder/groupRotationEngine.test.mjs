import test from 'node:test';
import assert from 'node:assert/strict';
import {
    computeGroupBounds,
    rotatePointAroundCenter,
    computeGroupRotationUpdates,
} from './groupRotationEngine.ts';

test('computeGroupBounds calculates accurate shared center for unequal blocks', () => {
    const bounds = computeGroupBounds([
        { id: 'a', left: 0, top: 0, width: 100, height: 40 },
        { id: 'b', left: 200, top: 100, width: 100, height: 100 },
    ]);
    assert.equal(bounds.left, 0);
    assert.equal(bounds.top, 0);
    assert.equal(bounds.right, 300);
    assert.equal(bounds.bottom, 200);
    assert.equal(bounds.centerX, 150);
    assert.equal(bounds.centerY, 100);
});

test('rotatePointAroundCenter rotates 90deg clockwise accurately', () => {
    const p = rotatePointAroundCenter(150, 100, 100, 100, 90);
    assert.ok(Math.abs(p.x - 100) < 0.001);
    assert.ok(Math.abs(p.y - 150) < 0.001);
});

test('two-block 90deg group rotation preserves relative distance and UUIDs', () => {
    const items = [
        { id: 'b1', left: 0, top: 0, width: 100, height: 100, rotation: 0 },
        { id: 'b2', left: 200, top: 0, width: 100, height: 100, rotation: 0 },
    ];
    const updates = computeGroupRotationUpdates(items, 90);
    assert.equal(updates.length, 2);
    assert.equal(updates[0].id, 'b1');
    assert.equal(updates[1].id, 'b2');
    assert.equal(updates[0].nextRotation, 90);
    assert.equal(updates[1].nextRotation, 90);
    // Centers were (50,50) and (250,50) around (150,50) -> rotated 90deg => (150,-50) and (150,150)
    assert.equal(updates[0].nextLeft, 100);
    assert.equal(updates[0].nextTop, -100);
    assert.equal(updates[1].nextLeft, 100);
    assert.equal(updates[1].nextTop, 100);
});

test('three-block and five-block group rotation around custom center preserves all UUIDs', () => {
    const five = [
        { id: 'u1', left: 0, top: 0, width: 80, height: 40, rotation: 15 },
        { id: 'u2', left: 100, top: 20, width: 120, height: 60, rotation: 0 },
        { id: 'u3', left: 240, top: 50, width: 60, height: 90, rotation: -15 },
        { id: 'u4', left: 40, top: 150, width: 100, height: 50, rotation: 30 },
        { id: 'u5', left: 180, top: 180, width: 140, height: 80, rotation: 0 },
    ];
    const updates = computeGroupRotationUpdates(five, 45, { x: 160, y: 130 });
    assert.deepEqual(updates.map((u) => u.id), ['u1', 'u2', 'u3', 'u4', 'u5']);
    assert.deepEqual(updates.map((u) => u.nextRotation), [60, 45, 30, 75, 45]);
});
