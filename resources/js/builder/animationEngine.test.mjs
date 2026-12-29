import test from 'node:test';
import assert from 'node:assert/strict';
import {
    ANIMATION_PRESETS,
    isValidKeyframeName,
    validateKeyframeStop,
    serializeKeyframes,
} from './animationEngine.ts';

test('ANIMATION_PRESETS covers Fade, Slide, Zoom, Rotate, Bounce, and Pulse', () => {
    const ids = ANIMATION_PRESETS.map((p) => p.id);
    for (const req of ['fade-in', 'slide-up', 'zoom-in', 'rotate', 'bounce', 'pulse']) {
        assert.ok(ids.includes(req), `Missing preset ${req}`);
    }
});

test('serializeKeyframes validates stops and rejects malicious CSS', () => {
    const css = serializeKeyframes('cms-custom-pop', [
        { percent: 0, opacity: 0, transform: 'scale(0.9)' },
        { percent: 100, opacity: 1, transform: 'scale(1)' },
    ]);
    assert.equal(css, '@keyframes cms-custom-pop { 0% { opacity: 0; transform: scale(0.9); } 100% { opacity: 1; transform: scale(1); } }');

    assert.equal(isValidKeyframeName('bad; } body {'), false);
    assert.equal(validateKeyframeStop({ percent: 50, transform: 'url(javascript:alert(1))' }), false);
    assert.equal(serializeKeyframes('cms-bad', [{ percent: 0, opacity: 2 }, { percent: 100, opacity: 1 }]), '');
});
