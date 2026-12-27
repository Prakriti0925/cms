import test from 'node:test';
import assert from 'node:assert/strict';
import {
    analyzePageAccessibility,
    analyzePageConsistency,
    analyzePageLayout,
} from './layoutDiagnostics.ts';

test('flags missing image alt but ignores decorative images', () => {
    const blocks = [
        { id: 'img-1', type: 'image', data: { media_url: '/a.png', alt: '' } },
        { id: 'img-2', type: 'image', data: { media_url: '/b.png', alt: '', decorative: true } },
        { id: 'img-3', type: 'image', data: { media_url: '/c.png', alt: 'Team photo' } },
    ];
    const res = analyzePageAccessibility(blocks);
    assert.equal(res.length, 1);
    assert.equal(res[0].id, 'a11y-missing-alt');
    assert.equal(res[0].blockId, 'img-1');
    assert.equal(res[0].severity, 'critical');
});

test('flags skipped heading levels (H1 -> H3) and multiple H1s with safe fixes', () => {
    const blocks = [
        { id: 'h-1', type: 'heading', data: { level: 'h1', text: 'Main' } },
        { id: 'h-2', type: 'heading', data: { level: 'h3', text: 'Skipped' } },
        { id: 'h-3', type: 'heading', data: { level: 'h1', text: 'Second H1' } },
    ];
    const res = analyzePageAccessibility(blocks);
    const skip = res.find((d) => d.id === 'a11y-heading-skip');
    const multi = res.find((d) => d.id === 'a11y-multiple-h1');
    assert.ok(skip);
    assert.equal(skip.blockId, 'h-2');
    assert.deepEqual(skip.fixFields, { level: 'h2' });
    assert.ok(multi);
    assert.equal(multi.blockId, 'h-3');
    assert.deepEqual(multi.fixFields, { level: 'h2' });
});

test('flags empty button and generic link but allows aria-labeled icon button', () => {
    const blocks = [
        { id: 'btn-empty', type: 'button', data: { label: '' } },
        { id: 'btn-icon', type: 'button', data: { label: '', aria_label: 'Close modal' } },
        { id: 'lnk-empty', type: 'link', data: { label: '' } },
        { id: 'lnk-generic', type: 'link', data: { label: 'Click here' } },
    ];
    const res = analyzePageAccessibility(blocks);
    const ids = res.map((d) => `${d.blockId}:${d.id}`);
    assert.ok(ids.includes('btn-empty:a11y-button-empty'));
    assert.ok(!ids.some((s) => s.startsWith('btn-icon:')));
    assert.ok(ids.includes('lnk-empty:a11y-link-empty'));
    assert.ok(ids.includes('lnk-generic:a11y-link-generic'));
});

test('flags repeated non-tokenized colors and excessive font sizes without false positives', () => {
    const cleanBlocks = [
        { id: 'b1', type: 'text', data: { style: { base: { normal: { color: 'var(--cms-color-primary)', font_size: '16px' } } } } },
        { id: 'b2', type: 'text', data: { style: { base: { normal: { color: 'var(--cms-color-primary)', font_size: '20px' } } } } },
    ];
    assert.equal(analyzePageConsistency(cleanBlocks, 'base', 'normal').length, 0);

    const messyBlocks = [1, 2, 3, 4, 5, 6].map((n) => ({
        id: `m-${n}`,
        type: 'text',
        data: { style: { base: { normal: { color: '#ff0055', font_size: `${12 + n * 2}px` } } } },
    }));
    const res = analyzePageConsistency(messyBlocks, 'base', 'normal');
    assert.ok(res.some((d) => d.id === 'consistency-font-sizes'));
    assert.ok(res.some((d) => d.id.startsWith('consistency-color-')));
});

test('analyzePageLayout combines layout, accessibility, and consistency findings', () => {
    const blocks = [
        { id: 'img-1', type: 'image', data: { media_url: '/x.png', alt: '', style: { base: { normal: { width: '600px' } } } } },
    ];
    const res = analyzePageLayout(blocks, 'base', 'normal');
    assert.ok(res.some((d) => d.category === 'layout' && d.id === 'fixed-width-overflow'));
    assert.ok(res.some((d) => d.category === 'accessibility' && d.id === 'a11y-missing-alt'));
});
