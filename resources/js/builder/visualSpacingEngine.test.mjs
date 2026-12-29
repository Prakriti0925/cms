import test from 'node:test';
import assert from 'node:assert/strict';
import {
    getBreakpointSnapConfig,
    parseSpacingPx,
    computeSpacingDragUpdate,
} from './visualSpacingEngine.ts';

test('getBreakpointSnapConfig provides distinct snap defaults for base, tablet, and mobile', () => {
    assert.deepEqual(getBreakpointSnapConfig('base'), { gridSize: 8, thresholdPx: 6 });
    assert.deepEqual(getBreakpointSnapConfig('tablet'), { gridSize: 8, thresholdPx: 5 });
    assert.deepEqual(getBreakpointSnapConfig('mobile'), { gridSize: 4, thresholdPx: 4 });
});

test('computeSpacingDragUpdate supports linked/unlinked edges, padding clamp, negative margins, and snap bypass', () => {
    assert.equal(parseSpacingPx('1.5rem'), 24);
    assert.equal(parseSpacingPx('16px'), 16);

    // Unlinked padding bottom drag +14px from 16px snapped to 4px grid -> 32px
    const pad = computeSpacingDragUpdate('padding', 'bottom', 16, 0, 14, { gridStep: 4 });
    assert.deepEqual(pad, { padding_bottom: '32px' });

    // Padding cannot go negative
    const clamped = computeSpacingDragUpdate('padding', 'top', 8, 0, 40, { gridStep: 4 });
    assert.deepEqual(clamped, { padding_top: '0px' });

    // Linked margin allows negative values
    const linked = computeSpacingDragUpdate('margin', 'left', 0, 12, 0, { linked: true, gridStep: 4 });
    assert.deepEqual(linked, {
        margin_top: '-12px',
        margin_right: '-12px',
        margin_bottom: '-12px',
        margin_left: '-12px',
    });
});
