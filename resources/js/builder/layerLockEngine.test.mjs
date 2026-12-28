import test from 'node:test';
import assert from 'node:assert/strict';
import {
    isBlockLocked,
    setBlocksLockState,
    filterUnlockedIds,
} from './layerLockEngine.ts';

function makeTree() {
    return [
        { id: 'b1', type: 'heading', data: { text: 'Hello' } },
        {
            id: 'c1',
            type: 'flexbox',
            data: {
                blocks: [
                    { id: 'c1-a', type: 'text', data: {} },
                    { id: 'c1-b', type: 'button', data: {} },
                ],
            },
        },
        { id: 'b2', type: 'image', data: {} },
    ];
}

test('locks and unlocks individual and batch blocks', () => {
    const tree = makeTree();
    assert.equal(isBlockLocked(tree[0]), false);
    assert.equal(setBlocksLockState(tree, ['b1', 'b2'], true), true);
    assert.equal(isBlockLocked(tree[0]), true);
    assert.equal(isBlockLocked(tree[2]), true);
    assert.equal(isBlockLocked(tree[1]), false);

    assert.deepEqual(filterUnlockedIds(tree, ['b1', 'c1', 'b2']), ['c1']);

    assert.equal(setBlocksLockState(tree, ['b1'], false), true);
    assert.equal(isBlockLocked(tree[0]), false);
    assert.equal(isBlockLocked(tree[2]), true);
});

test('recursive container locking locks and unlocks nested children', () => {
    const tree = makeTree();
    assert.equal(setBlocksLockState(tree, ['c1'], true, true), true);
    assert.equal(isBlockLocked(tree[1]), true);
    assert.equal(isBlockLocked(tree[1].data.blocks[0]), true);
    assert.equal(isBlockLocked(tree[1].data.blocks[1]), true);
    assert.deepEqual(filterUnlockedIds(tree, ['b1', 'c1', 'c1-a', 'c1-b']), ['b1']);

    assert.equal(setBlocksLockState(tree, ['c1'], false, true), true);
    assert.equal(isBlockLocked(tree[1].data.blocks[0]), false);
});
