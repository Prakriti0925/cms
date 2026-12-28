import test from 'node:test';
import assert from 'node:assert/strict';
import {
    MIN_ZOOM,
    MAX_ZOOM,
    clampZoom,
    zoomAroundPoint,
    stepZoom,
    computeFitToScreen,
    computeFitToRect,
    clientToCanvasPoint,
} from './canvasViewport.ts';

test('clampZoom enforces 10% to 400% range', () => {
    assert.equal(clampZoom(0.01), MIN_ZOOM);
    assert.equal(clampZoom(10), MAX_ZOOM);
    assert.equal(clampZoom(1.5), 1.5);
});

test('zoomAroundPoint preserves canvas coordinate under pointer across 50%-400%', () => {
    const start = { zoom: 1, panX: 0, panY: 0 };
    const px = 400;
    const py = 300;
    for (const z of [0.5, 0.75, 1.5, 2, 4]) {
        const next = zoomAroundPoint(start, z, px, py);
        const mapped = clientToCanvasPoint(px, py, next);
        assert.ok(Math.abs(mapped.x - px) < 0.05);
        assert.ok(Math.abs(mapped.y - py) < 0.05);
    }
});

test('stepZoom steps cleanly in and out within bounds', () => {
    assert.equal(stepZoom(1, 'in'), 1.25);
    assert.equal(stepZoom(1, 'out'), 0.75);
    assert.equal(stepZoom(4, 'in'), 4);
    assert.equal(stepZoom(0.1, 'out'), 0.1);
});

test('computeFitToScreen and computeFitToRect center target cleanly', () => {
    const fit = computeFitToScreen(1000, 800, 1440, 900, 40);
    assert.ok(fit.zoom > 0.5 && fit.zoom < 1);
    assert.ok(Number.isFinite(fit.panX) && Number.isFinite(fit.panY));

    const focus = computeFitToRect(1000, 800, { left: 200, top: 100, width: 300, height: 200 });
    assert.ok(focus.zoom >= 1 && focus.zoom <= 2);
});
