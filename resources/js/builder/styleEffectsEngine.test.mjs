import test from 'node:test';
import assert from 'node:assert/strict';
import {
    parseGradient,
    serializeGradient,
    parseBoxShadows,
    serializeBoxShadows,
    parseFilters,
    serializeFilters,
    DEFAULT_FILTERS,
} from './styleEffectsEngine.ts';

test('gradient hydration and serialization round-trip', () => {
    const css = 'linear-gradient(90deg, #ff0000 0%, #00ff00 50%, #0000ff 100%)';
    const parsed = parseGradient(css);
    assert.ok(parsed);
    assert.equal(parsed.type, 'linear');
    assert.equal(parsed.angle, 90);
    assert.equal(parsed.stops.length, 3);
    assert.equal(serializeGradient(parsed), css);
});

test('multi-layer box shadow hydration and RGBA serialization', () => {
    const css = '0px 4px 12px 0px rgba(15, 23, 42, 0.25), inset 0px 1px 2px 0px rgba(255, 255, 255, 0.5)';
    const layers = parseBoxShadows(css);
    assert.equal(layers.length, 2);
    assert.equal(layers[0].y, 4);
    assert.equal(layers[0].opacity, 0.25);
    assert.equal(layers[1].inset, true);
    assert.equal(serializeBoxShadows(layers), css);
});

test('filter state hydration, serialization, and reset', () => {
    const f = { ...DEFAULT_FILTERS, blur: 6, brightness: 115, grayscale: 20, hueRotate: 45 };
    const css = serializeFilters(f);
    assert.equal(css, 'blur(6px) brightness(115%) grayscale(20%) hue-rotate(45deg)');
    const reparsed = parseFilters(css);
    assert.deepEqual(reparsed, f);
    assert.equal(serializeFilters(DEFAULT_FILTERS), '');
});
