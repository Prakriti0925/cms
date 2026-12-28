import test from 'node:test';
import assert from 'node:assert/strict';
import { cloneBlockWithNewIds, duplicateBlocksInTree } from './duplicationEngine.ts';
import { hasDuplicateIds } from './groupingEngine.ts';

let seq = 0;
const makeId = () => `dup-${++seq}`;

test('cloneBlockWithNewIds generates fresh UUIDs, strips html_id, preserves styles & preset_id, and applies grid-snapped offset', () => {
    seq = 0;
    const orig = {
        id: 'orig-1',
        type: 'flexbox',
        schema_version: 1,
        preset_id: 42,
        sync_mode: 'linked',
        data: {
            html_id: 'hero-section',
            anchor_id: 'top',
            style: { base: { normal: { position: 'relative', left: '10px', top: '10px' } }, mobile: { normal: { gap: '8px' } } },
            blocks: [{ id: 'child-1', type: 'heading', schema_version: 1, data: { text: 'Hi' } }],
        },
    };
    const { block: dup, idMap } = cloneBlockWithNewIds(orig, makeId, { offsetX: 20, offsetY: 20, gridSize: 8 });
    assert.notEqual(dup.id, orig.id);
    assert.notEqual(dup.data.blocks[0].id, 'child-1');
    assert.equal(idMap.get('orig-1'), dup.id);
    assert.equal(idMap.get('child-1'), dup.data.blocks[0].id);
    assert.equal('html_id' in dup.data, false);
    assert.equal('anchor_id' in dup.data, false);
    assert.equal(dup.preset_id, 42);
    assert.equal(dup.data.style.mobile.normal.gap, '8px');
    // 10 + 20 = 30 -> snapped to 8px grid => 32px
    assert.equal(dup.data.style.base.normal.left, '32px');
    assert.equal(dup.data.style.base.normal.top, '32px');
});

test('duplicateBlocksInTree duplicates multiple blocks & groups with zero duplicate UUIDs', () => {
    seq = 0;
    const tree = [
        { id: 'a', type: 'heading', schema_version: 1, data: {} },
        { id: 'b', type: 'text', schema_version: 1, data: {} },
    ];
    const res = duplicateBlocksInTree(tree, ['a', 'b'], makeId, { offsetX: 20, offsetY: 20 });
    assert.equal(res.changed, true);
    assert.equal(res.blocks.length, 4);
    assert.equal(res.newIds.length, 2);
    assert.equal(hasDuplicateIds(res.blocks), false);
});
