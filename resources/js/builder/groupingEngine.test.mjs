import test from 'node:test';
import assert from 'node:assert/strict';
import {
    groupBlocksInTree,
    ungroupBlockInTree,
    updateGroupInTree,
    hasDuplicateIds,
} from './groupingEngine.ts';

function makeBlocks() {
    return [
        { id: 'b1', type: 'heading', data: { text: 'H1', style: { base: { normal: { color: '#111' } } } } },
        { id: 'b2', type: 'text', data: { text: 'Body', style: { mobile: { normal: { font_size: '14px' } } } } },
        { id: 'b3', type: 'button', data: { label: 'CTA' } },
    ];
}

test('groupBlocksInTree and ungroupBlockInTree preserve UUIDs, ordering, and styles without duplicates', () => {
    const tree = makeBlocks();
    const g = groupBlocksInTree(tree, ['b1', 'b2'], 'grp-1', 'Hero Group');
    assert.equal(g.changed, true);
    assert.equal(g.blocks.length, 2);
    assert.equal(g.blocks[0].id, 'grp-1');
    assert.deepEqual(g.blocks[0].data.blocks.map((c) => c.id), ['b1', 'b2']);
    assert.equal(g.blocks[0].data.blocks[1].data.style.mobile.normal.font_size, '14px');
    assert.equal(hasDuplicateIds(g.blocks), false);

    // Update group metadata without touching child UUIDs
    const u = updateGroupInTree(g.blocks, 'grp-1', { _label: 'Renamed Group', _locked: true });
    assert.equal(u.changed, true);
    assert.equal(u.blocks[0].data._label, 'Renamed Group');
    assert.equal(u.blocks[0].data._locked, true);

    // Ungroup restores original ordering & IDs
    const ug = ungroupBlockInTree(u.blocks, 'grp-1');
    assert.equal(ug.changed, true);
    assert.deepEqual(ug.blocks.map((b) => b.id), ['b1', 'b2', 'b3']);
    assert.equal(hasDuplicateIds(ug.blocks), false);
});

test('supports nested groups and rejects duplicate group IDs', () => {
    const tree = makeBlocks();
    const g1 = groupBlocksInTree(tree, ['b1', 'b2'], 'grp-inner');
    const g2 = groupBlocksInTree(g1.blocks, ['grp-inner', 'b3'], 'grp-outer');
    assert.equal(g2.changed, true);
    assert.equal(g2.blocks.length, 1);
    assert.equal(g2.blocks[0].id, 'grp-outer');
    assert.equal(hasDuplicateIds(g2.blocks), false);

    // Duplicate group ID rejected
    const dup = groupBlocksInTree(g2.blocks, ['b1', 'b2'], 'grp-inner');
    assert.equal(dup.changed, false);
});
