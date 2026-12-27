import test from 'node:test';
import assert from 'node:assert/strict';
import { canDropBlock, transformSideBySide } from './dropResolver.ts';

function collectIds(blocks, acc = []) {
    for (const b of blocks) {
        acc.push(b.id);
        if (Array.isArray(b.data?.blocks)) collectIds(b.data.blocks, acc);
    }
    return acc;
}

test('rejects self-drop, circular nesting, and inside-drop on non-containers', () => {
    const tree = [
        {
            id: 'sec-1',
            type: 'flexbox',
            data: {
                blocks: [
                    { id: 'child-1', type: 'heading', data: { heading: 'Hello' } },
                ],
            },
        },
        { id: 'txt-1', type: 'text', data: { content: 'Body' } },
    ];

    assert.equal(canDropBlock(tree, 'sec-1', 'sec-1', 'before').allowed, false);
    assert.equal(canDropBlock(tree, 'sec-1', 'child-1', 'before').allowed, false);
    assert.equal(canDropBlock(tree, 'sec-1', 'child-1', 'inside').allowed, false);
    assert.equal(canDropBlock(tree, 'child-1', 'txt-1', 'inside').allowed, false);
    assert.equal(canDropBlock(tree, 'txt-1', 'sec-1', 'inside').allowed, true);
    assert.equal(canDropBlock(tree, 'child-1', 'txt-1', 'before').allowed, true);
});

test('transforms 1-column blocks into a 2-column responsive Flexbox row preserving UUIDs with zero duplicates', () => {
    const tree = [
        { id: 'h-1', type: 'heading', data: { heading: 'Left' } },
        { id: 't-1', type: 'text', data: { content: 'Right' } },
    ];

    const next = transformSideBySide(tree, 't-1', 'h-1', 'right', () => 'flex-new');
    assert.ok(next);
    assert.equal(next.length, 1);
    assert.equal(next[0].id, 'flex-new');
    assert.equal(next[0].type, 'flexbox');
    assert.equal(next[0].data.blocks.length, 2);
    assert.equal(next[0].data.blocks[0].id, 'h-1');
    assert.equal(next[0].data.blocks[1].id, 't-1');
    assert.equal(next[0].data.style.mobile.normal.flex_direction, 'column');

    const ids = collectIds(next);
    assert.equal(new Set(ids).size, ids.length, 'No duplicate block IDs allowed');
});
