import test from 'node:test';
import assert from 'node:assert/strict';
import { resolveMarqueeSelection } from './multiSelectionEngine.ts';

test('selects intersecting blocks, excludes nested descendants, and supports Shift/Ctrl modifiers', () => {
    const boxes = [
        { id: 'sec-1', parentId: null, rect: { left: 0, top: 0, right: 400, bottom: 200 } },
        { id: 'child-1', parentId: 'sec-1', rect: { left: 20, top: 20, right: 200, bottom: 80 } },
        { id: 'blk-2', parentId: null, rect: { left: 0, top: 220, right: 400, bottom: 300 } },
        { id: 'blk-3', parentId: null, rect: { left: 0, top: 320, right: 400, bottom: 400 } },
    ];

    // Drag across sec-1 and blk-2 -> child-1 excluded because sec-1 is selected
    const sel1 = resolveMarqueeSelection({ left: 10, top: 10, right: 100, bottom: 250 }, boxes, [], 'replace');
    assert.deepEqual(sel1, ['sec-1', 'blk-2']);

    // Shift-add blk-3
    const sel2 = resolveMarqueeSelection({ left: 10, top: 330, right: 100, bottom: 380 }, boxes, sel1, 'add');
    assert.deepEqual(sel2, ['sec-1', 'blk-2', 'blk-3']);

    // Ctrl-toggle blk-2 off
    const sel3 = resolveMarqueeSelection({ left: 10, top: 230, right: 100, bottom: 260 }, boxes, sel2, 'toggle');
    assert.deepEqual(sel3, ['sec-1', 'blk-3']);
});
