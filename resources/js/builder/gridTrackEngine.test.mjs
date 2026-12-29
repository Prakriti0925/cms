import test from 'node:test';
import assert from 'node:assert/strict';
import {
    parseGridTracks,
    serializeGridTracks,
    addGridTrack,
    removeGridTrack,
    updateGridTrack,
    validateGridTemplateAreas,
} from './gridTrackEngine.ts';

test('parses, adds, updates, removes, and serializes grid tracks', () => {
    const t = parseGridTracks('repeat(3, minmax(0, 1fr))');
    assert.deepEqual(t, ['minmax(0, 1fr)', 'minmax(0, 1fr)', 'minmax(0, 1fr)']);

    const resized = updateGridTrack(t, 1, '2fr');
    assert.equal(serializeGridTracks(resized), 'minmax(0, 1fr) 2fr minmax(0, 1fr)');

    const added = addGridTrack(resized, '200px');
    assert.equal(added.length, 4);
    assert.equal(added[3], '200px');

    const removed = removeGridTrack(added, 0);
    assert.equal(removed.length, 3);
});

test('validateGridTemplateAreas enforces rectangular matrix and rejects malicious CSS', () => {
    assert.equal(validateGridTemplateAreas('"header header" "sidebar main"'), true);
    assert.equal(validateGridTemplateAreas('"a . b" "a c b"'), true);
    assert.equal(validateGridTemplateAreas('"header header" "onlyone"'), false);
    assert.equal(validateGridTemplateAreas('"header"; color: red'), false);
    assert.equal(validateGridTemplateAreas('"url(javascript:alert(1))"'), false);
});
