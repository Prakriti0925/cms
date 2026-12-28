import test from 'node:test';
import assert from 'node:assert/strict';
import { reorderLayer } from './layerEngine.ts';

test('reorders layers front, forward, backward, back and detects no-ops', () => {
    const blocks = [
        { id: 'a', type: 'heading', data: {} },
        { id: 'b', type: 'heading', data: {} },
        { id: 'c', type: 'heading', data: {} },
    ];

    const r1 = reorderLayer(blocks, 'a', 'front');
    assert.equal(r1.changed, true);
    assert.deepEqual(r1.blocks.map((b) => b.id), ['b', 'c', 'a']);

    // Already at front -> no-op
    const noop = reorderLayer(r1.blocks, 'a', 'front');
    assert.equal(noop.changed, false);

    const r2 = reorderLayer(r1.blocks, 'a', 'backward');
    assert.deepEqual(r2.blocks.map((b) => b.id), ['b', 'a', 'c']);

    const r3 = reorderLayer(r2.blocks, 'c', 'back');
    assert.deepEqual(r3.blocks.map((b) => b.id), ['c', 'b', 'a']);
});

test('preserves nested container isolation when reordering children', () => {
    const blocks = [
        {
            id: 'box',
            type: 'flexbox',
            data: {
                blocks: [
                    { id: 'c1', type: 'text', data: {} },
                    { id: 'c2', type: 'text', data: {} },
                ],
            },
        },
        { id: 'root-2', type: 'heading', data: {} },
    ];

    const res = reorderLayer(blocks, 'c1', 'forward');
    assert.equal(res.changed, true);
    assert.equal(res.blocks.length, 2);
    assert.deepEqual(res.blocks[0].data.blocks.map((b) => b.id), ['c2', 'c1']);
});
