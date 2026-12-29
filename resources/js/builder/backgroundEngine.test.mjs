import test from 'node:test';
import assert from 'node:assert/strict';
import {
    createDefaultLayer,
    isSafeBgImageUrl,
    serializeBackgroundLayers,
    parseBackgroundLayers,
    reorderBackgroundLayers,
    duplicateBackgroundLayer,
    removeBackgroundLayer,
} from './backgroundEngine.ts';

test('serializes and hydrates stacked linear, conic, and image layers with first layer on top', () => {
    const l1 = createDefaultLayer('linear', 'l1');
    l1.angle = 90;
    const l2 = createDefaultLayer('conic', 'l2');
    l2.angle = 45;
    const l3 = createDefaultLayer('image', 'l3');
    l3.imageUrl = '/storage/hero.jpg';

    const css = serializeBackgroundLayers([l1, l2, l3]);
    assert.ok(css.startsWith('linear-gradient(90deg,'));
    assert.ok(css.includes('conic-gradient(from 45deg,'));
    assert.ok(css.includes('url("/storage/hero.jpg")'));

    const hydrated = parseBackgroundLayers(css);
    assert.equal(hydrated.length, 3);
    assert.equal(hydrated[0].type, 'linear');
    assert.equal(hydrated[1].type, 'conic');
    assert.equal(hydrated[2].type, 'image');
    assert.equal(hydrated[2].imageUrl, '/storage/hero.jpg');
});

test('reorder, duplicate, remove, and URL security validation', () => {
    assert.equal(isSafeBgImageUrl('/storage/a.png'), true);
    assert.equal(isSafeBgImageUrl('https://evil.example/track.png'), false);
    assert.equal(isSafeBgImageUrl('javascript:alert(1)'), false);
    assert.equal(isSafeBgImageUrl('data:text/html,<script>'), false);

    const a = createDefaultLayer('linear', 'a');
    const b = createDefaultLayer('radial', 'b');
    const reordered = reorderBackgroundLayers([a, b], 0, 1);
    assert.deepEqual(reordered.map((x) => x.id), ['b', 'a']);

    const duped = duplicateBackgroundLayer(reordered, 0, 'b-copy');
    assert.equal(duped.length, 3);
    assert.equal(duped[1].id, 'b-copy');

    const removed = removeBackgroundLayer(duped, 1);
    assert.deepEqual(removed.map((x) => x.id), ['b', 'a']);
});
