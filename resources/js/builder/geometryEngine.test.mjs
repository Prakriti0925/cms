import test from 'node:test';
import assert from 'node:assert/strict';
import { computeEqualDistributionGaps, measureActualGaps } from './geometryEngine.ts';

test('computes equal horizontal gap across unequal-width blocks', () => {
    const items = [
        { id: 'a', left: 0, top: 0, width: 100, height: 40 },
        { id: 'b', left: 110, top: 0, width: 160, height: 40 },
        { id: 'c', left: 320, top: 0, width: 80, height: 40 },
    ];
    // span = 400, totalSize = 340, 2 gaps => 30px each
    const plan = computeEqualDistributionGaps(items, 'horizontal', 8);
    assert.equal(plan.gapPx, 30);
    assert.deepEqual(plan.orderedIds, ['a', 'b', 'c']);
});

test('computes equal vertical gap with negative and fractional coordinates', () => {
    const items = [
        { id: 'top', left: 0, top: -20.4, width: 200, height: 50.2 },
        { id: 'mid', left: 0, top: 40.1, width: 200, height: 70.3 },
        { id: 'bot', left: 0, top: 159.6, width: 200, height: 40.0 },
    ];
    // span = 199.6 - (-20.4) = 220, totalSize = 160.5, 2 gaps => 29.75 -> 30px
    const plan = computeEqualDistributionGaps(items, 'vertical', 8);
    assert.equal(plan.gapPx, 30);
});

test('enforces minimum spacing constraint and measures actual gaps', () => {
    const overlapping = [
        { id: 'x', left: 0, top: 0, width: 100, height: 50 },
        { id: 'y', left: 0, top: 20, width: 100, height: 50 },
    ];
    assert.equal(computeEqualDistributionGaps(overlapping, 'vertical', 12).gapPx, 12);
    assert.deepEqual(
        measureActualGaps(
            [
                { left: 0, top: 0, width: 100, height: 40 },
                { left: 0, top: 64, width: 100, height: 80 },
                { left: 0, top: 168, width: 100, height: 30 },
            ],
            'vertical',
        ),
        [24, 24],
    );
});
