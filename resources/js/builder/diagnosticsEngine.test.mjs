import test from 'node:test';
import assert from 'node:assert/strict';
import { parseColor, compositeColors, evaluateContrast } from './contrastEngine.ts';
import { analyzeAccessibilityDocument } from './accessibilityEngine.ts';
import { analyzePerformanceDocument } from './performanceDiagnostics.ts';
import { analyzeDesignQualityDocument } from './designQualityEngine.ts';

test('contrastEngine parses HEX/RGB/HSL/transparent, composites alpha, and calculates WCAG AA/AAA ratios', () => {
    assert.deepEqual(parseColor('#ffffff'), { r: 255, g: 255, b: 255, a: 1 });
    assert.deepEqual(parseColor('rgb(17, 24, 39)'), { r: 17, g: 24, b: 39, a: 1 });
    assert.deepEqual(parseColor('transparent'), { r: 0, g: 0, b: 0, a: 0 });
    const comp = compositeColors({ r: 0, g: 0, b: 0, a: 0.5 }, { r: 255, g: 255, b: 255, a: 1 });
    assert.equal(comp.r, 128);

    const pass = evaluateContrast('#111827', '#ffffff');
    assert.equal(pass?.passesAA, true);
    assert.equal(pass?.passesAAA, true);

    const fail = evaluateContrast('#cccccc', '#ffffff');
    assert.equal(fail?.passesAA, false);
    assert.equal(fail?.suggestedFg, '#111827');
});

test('accessibilityEngine detects missing alt, duplicate IDs, skipped headings, and empty buttons', () => {
    const blocks = [
        { id: 'b1', type: 'heading', data: { level: 'h1', html_id: 'hero' } },
        { id: 'b2', type: 'heading', data: { level: 'h4', html_id: 'hero' } },
        { id: 'b3', type: 'image', data: { src: '/a.jpg', alt: '' } },
        { id: 'b4', type: 'button', data: { label: '' } },
    ];
    const issues = analyzeAccessibilityDocument(blocks);
    const rules = issues.map((i) => i.rule);
    assert.ok(rules.includes('duplicate-id'));
    assert.ok(rules.includes('heading-order'));
    assert.ok(rules.includes('image-alt'));
    assert.ok(rules.includes('button-name'));
});

test('performanceDiagnostics flags excessive blur/backdrop-filter effects', () => {
    const blocks = Array.from({ length: 4 }, (_, i) => ({
        id: `p-${i}`,
        type: 'container',
        data: { style: { base: { normal: { backdrop_filter: 'blur(12px)' } } } },
    }));
    const issues = analyzePerformanceDocument(blocks);
    assert.ok(issues.some((i) => i.id === 'perf-expensive-effects' && i.measured === false));
});

test('designQualityEngine flags inconsistent border radii and shadows', () => {
    const blocks = ['2px', '4px', '8px', '12px', '16px'].map((r, i) => ({
        id: `q-${i}`,
        type: 'container',
        data: { style: { base: { normal: { border_radius: r, box_shadow: `0 ${i + 1}px 4px rgba(0,0,0,0.1)` } } } },
    }));
    const issues = analyzeDesignQualityDocument(blocks);
    assert.ok(issues.some((i) => i.id === 'dq-radii'));
    assert.ok(issues.some((i) => i.id === 'dq-shadows'));
});
