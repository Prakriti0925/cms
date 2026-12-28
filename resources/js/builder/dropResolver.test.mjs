import test from 'node:test';
import assert from 'node:assert/strict';
import {
    canDropBlock,
    placeBlockInGridCell,
    resolveGridCellFromPoint,
    transformSideBySide,
} from './dropResolver.ts';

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

test('resolves 1-indexed Grid cell coordinates from pointer position', () => {
    const rect = { left: 100, top: 200, width: 400, height: 200 };
    assert.deepEqual(resolveGridCellFromPoint(110, 210, rect, 4, 2), { col: 1, row: 1 });
    assert.deepEqual(resolveGridCellFromPoint(490, 390, rect, 4, 2), { col: 4, row: 2 });
    assert.deepEqual(resolveGridCellFromPoint(350, 250, rect, 4, 2), { col: 3, row: 1 });
});

test('places block (including nested Flexbox) into explicit Grid cell preserving UUID and preventing circular nesting', () => {
    const tree = [
        { id: 'grid-1', type: 'grid', data: { blocks: [] } },
        { id: 'flex-child', type: 'flexbox', data: { blocks: [{ id: 'inner-h', type: 'heading', data: { heading: 'Nested' } }] } },
    ];

    const placed = placeBlockInGridCell(tree, 'flex-child', 'grid-1', 3, 2, 'base', 'normal');
    assert.ok(placed);
    assert.equal(placed.length, 1);
    assert.equal(placed[0].data.blocks.length, 1);
    assert.equal(placed[0].data.blocks[0].id, 'flex-child');
    assert.equal(placed[0].data.blocks[0].data.style.base.normal.grid_column, '3');
    assert.equal(placed[0].data.blocks[0].data.style.base.normal.grid_row, '2');

    // Circular nesting: cannot place grid-1 inside its own descendant flex-child
    assert.equal(placeBlockInGridCell(placed, 'grid-1', 'flex-child', 1, 1), null);

    const ids = collectIds(placed);
    assert.equal(new Set(ids).size, ids.length);
});
