import test from 'node:test';
import assert from 'node:assert/strict';
import { parseTextShadows, serializeTextShadows } from './typographyEngine.ts';

test('multi-layer text-shadow hydration and RGBA serialization round-trip', () => {
    const css = '0px 2px 4px rgba(0, 0, 0, 0.35), 0px 0px 12px rgba(79, 70, 229, 0.6)';
    const layers = parseTextShadows(css);
    assert.equal(layers.length, 2);
    assert.equal(layers[0].y, 2);
    assert.equal(layers[0].blur, 4);
    assert.equal(layers[0].opacity, 0.35);
    assert.equal(layers[1].blur, 12);
    assert.equal(serializeTextShadows(layers), css);
    assert.deepEqual(parseTextShadows('none'), []);
    assert.deepEqual(parseTextShadows(''), []);
});
