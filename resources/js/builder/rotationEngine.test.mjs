import test from 'node:test';
import assert from 'node:assert/strict';
import {
    ROTATION_SNAP_ANGLES,
    normalizeAngle,
    snapAngle,
    computePointerAngle,
    computeRotationDelta,
    extractRotationFromTransform,
    mergeRotationIntoTransform,
    nudgeRotation,
} from './rotationEngine.ts';

test('ROTATION_SNAP_ANGLES includes required angles', () => {
    assert.deepEqual([...ROTATION_SNAP_ANGLES], [0, 15, 30, 45, 90, 180, 270, 360]);
});

test('computePointerAngle maps cardinal points accurately', () => {
    assert.equal(computePointerAngle(100, 100, 100, 50), 0);
    assert.equal(computePointerAngle(100, 100, 150, 100), 90);
    assert.equal(computePointerAngle(100, 100, 100, 150), 180);
    assert.equal(computePointerAngle(100, 100, 50, 100), 270);
});

test('snapAngle snaps to key angles, Shift snaps to 15deg, Alt bypasses', () => {
    assert.deepEqual(snapAngle(43, { enabled: true }), { angle: 45, snapped: true });
    assert.deepEqual(snapAngle(-88, { enabled: true }), { angle: -90, snapped: true });
    assert.deepEqual(snapAngle(22, { shiftKey: true }), { angle: 15, snapped: true });
    assert.deepEqual(snapAngle(23, { shiftKey: true }), { angle: 30, snapped: true });
    assert.deepEqual(snapAngle(44, { enabled: true, altKey: true }), { angle: 44, snapped: false });
});

test('computeRotationDelta handles 0/360 wrap without jump', () => {
    assert.equal(computeRotationDelta(355, 5, 0), 10);
    assert.equal(computeRotationDelta(5, 355, 0), -10);
});

test('extractRotationFromTransform & mergeRotationIntoTransform preserve other transforms', () => {
    assert.equal(extractRotationFromTransform('translateX(10px) rotate(-45deg) scale(1.2)'), -45);
    assert.equal(extractRotationFromTransform('scale(1.1)'), 0);

    const merged = mergeRotationIntoTransform('translateX(10px) scale(1.2)', 30);
    assert.equal(merged, 'translateX(10px) scale(1.2) rotate(30deg)');

    const replaced = mergeRotationIntoTransform('translateX(10px) rotate(30deg) scale(1.2)', -15);
    assert.equal(replaced, 'translateX(10px) scale(1.2) rotate(-15deg)');

    const cleared = mergeRotationIntoTransform('translateX(10px) rotate(30deg)', 0);
    assert.equal(cleared, 'translateX(10px)');
    assert.equal(mergeRotationIntoTransform('rotate(30deg)', 0), '');
});

test('nudgeRotation supports 1deg and 15deg Shift steps', () => {
    assert.equal(nudgeRotation(0, 'right', false), 1);
    assert.equal(nudgeRotation(0, 'left', false), -1);
    assert.equal(nudgeRotation(0, 'right', true), 15);
    assert.equal(nudgeRotation(0, 'left', true), -15);
    assert.equal(normalizeAngle(-0), 0);
});
