import test from 'node:test';
import assert from 'node:assert/strict';
import { computeSmartAlignment } from './alignmentEngine.ts';

test('detects left-edge, center, and top-edge alignment within tolerance', () => {
    const target = { left: 100, top: 200, width: 300, height: 100 };
    const moving = { left: 103, top: 202, width: 300, height: 80 };
    const res = computeSmartAlignment(moving, [target], 6, true);
    assert.ok(res.guides.some((g) => g.axis === 'x' && g.position === 100 && g.kind === 'edge'));
    assert.ok(res.guides.some((g) => g.axis === 'x' && g.position === 250 && g.kind === 'center'));
    assert.ok(res.guides.some((g) => g.axis === 'y' && g.position === 200 && g.kind === 'edge'));
    assert.equal(res.snappedX, 100);
    assert.equal(res.snappedY, 200);
});

test('detects equal vertical spacing between stacked siblings', () => {
    const s1 = { left: 0, top: 0, width: 200, height: 50 };
    const s2 = { left: 0, top: 74, width: 200, height: 50 }; // 24px gap
    const moving = { left: 0, top: 150, width: 200, height: 50 }; // 26px gap (within 6px of 24px)
    const res = computeSmartAlignment(moving, [s1, s2], 6, true);
    const sp = res.guides.find((g) => g.kind === 'spacing');
    assert.ok(sp);
    assert.equal(sp.label, '24px');
    assert.equal(res.snappedY, 148);
});

test('returns no guides or snap when snapping is disabled (Alt modifier)', () => {
    const target = { left: 100, top: 200, width: 300, height: 100 };
    const moving = { left: 100, top: 200, width: 300, height: 80 };
    const res = computeSmartAlignment(moving, [target], 6, false);
    assert.equal(res.guides.length, 0);
    assert.equal(res.snappedX, null);
    assert.equal(res.snappedY, null);
});

test('detects equal horizontal spacing between side-by-side siblings', () => {
    const s1 = { left: 0, top: 0, width: 100, height: 50 };
    const s2 = { left: 132, top: 0, width: 100, height: 50 }; // 32px gap
    const moving = { left: 266, top: 0, width: 100, height: 50 }; // 34px gap (within 6px of 32px)
    const res = computeSmartAlignment(moving, [s1, s2], 6, true);
    const sp = res.guides.find((g) => g.axis === 'x' && g.kind === 'spacing');
    assert.ok(sp);
    assert.equal(sp.label, '32px');
    assert.equal(res.snappedX, 264);
});
