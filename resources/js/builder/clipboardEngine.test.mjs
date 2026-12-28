import test from 'node:test';
import assert from 'node:assert/strict';
import {
    createBlocksClipboard,
    createStyleClipboard,
    validateClipboardPayload,
    prepareBlocksForPaste,
    mergePastedStyles,
} from './clipboardEngine.ts';

let seq = 0;
const makeId = () => `paste-${++seq}`;

test('validateClipboardPayload rejects malformed data and accepts valid payloads', () => {
    assert.equal(validateClipboardPayload(null), null);
    assert.equal(validateClipboardPayload({ version: 2, kind: 'blocks', blocks: [] }), null);
    assert.equal(validateClipboardPayload({ version: 1, kind: 'blocks', blocks: [{ bad: true }] }), null);
    assert.equal(validateClipboardPayload({ version: 1, kind: 'styles', style: [] }), null);

    const valid = createBlocksClipboard([{ id: 'b1', type: 'heading', schema_version: 1, data: {} }]);
    assert.ok(validateClipboardPayload(valid));
});

test('prepareBlocksForPaste remaps UUIDs and supports structure-only mode', () => {
    seq = 0;
    const payload = createBlocksClipboard([
        {
            id: 'orig-1',
            type: 'flexbox',
            schema_version: 1,
            data: {
                style: { base: { normal: { color: '#ff0000', transform: 'rotate(15deg)' } } },
                blocks: [{ id: 'child-1', type: 'text', schema_version: 1, data: { style: { base: { normal: { font_size: '20px' } } } } }],
            },
        },
    ]);

    const full = prepareBlocksForPaste(payload, makeId, 'full');
    assert.equal(full.length, 1);
    assert.notEqual(full[0].id, 'orig-1');
    assert.notEqual(full[0].data.blocks[0].id, 'child-1');
    assert.equal(full[0].data.style.base.normal.transform, 'rotate(15deg)');

    const structOnly = prepareBlocksForPaste(payload, makeId, 'structure');
    assert.deepEqual(structOnly[0].data.style, {});
    assert.deepEqual(structOnly[0].data.blocks[0].data.style, {});
});

test('mergePastedStyles supports all, responsive_only, and across_breakpoints modes', () => {
    const src = {
        base: { normal: { color: '#111', transform: 'rotate(30deg)' } },
        tablet: { normal: { gap: '16px' } },
        mobile: { normal: { gap: '8px' } },
    };
    const tgt = {
        base: { normal: { color: '#999' } },
    };

    const respOnly = mergePastedStyles(tgt, src, 'responsive_only');
    assert.equal(respOnly.base.normal.color, '#999');
    assert.equal(respOnly.tablet.normal.gap, '16px');
    assert.equal(respOnly.mobile.normal.gap, '8px');

    const cross = mergePastedStyles(tgt, src, 'across_breakpoints', 'mobile', 'base');
    assert.equal(cross.mobile.normal.transform, 'rotate(30deg)');
    assert.equal(cross.base.normal.color, '#999');

    const styleClip = createStyleClipboard(src, 'base');
    assert.ok(validateClipboardPayload(styleClip));
});
