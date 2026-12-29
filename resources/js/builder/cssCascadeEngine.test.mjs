import test from 'node:test';
import assert from 'node:assert/strict';
import {
    calculateSpecificity,
    compareSpecificity,
    parseCssDeclarations,
    resolveCssVariable,
    buildCascadeEntries,
} from './cssCascadeEngine.ts';

test('calculateSpecificity & compareSpecificity compute accurate CSS specificity tuples', () => {
    assert.deepEqual(calculateSpecificity('#hero .card:hover > h2::before'), [1, 2, 2]);
    assert.deepEqual(calculateSpecificity('[data-cms-block-id="b1"]:hover'), [0, 2, 0]);
    assert.ok(compareSpecificity([1, 0, 0], [0, 10, 0]) > 0);
    assert.ok(compareSpecificity([0, 2, 0], [0, 1, 0]) > 0);
});

test('parseCssDeclarations parses declarations safely and detects !important', () => {
    const parsed = parseCssDeclarations('color: #111827; /* comment */ font-size: 1.5rem !important; bad!prop: 1;');
    assert.equal(parsed.length, 2);
    assert.deepEqual(parsed[0], { property: 'color', value: '#111827', important: false });
    assert.deepEqual(parsed[1], { property: 'font-size', value: '1.5rem', important: true });
});

test('resolveCssVariable resolves design tokens and handles fallbacks', () => {
    const vars = { '--cms-color-primary': '#4f46e5' };
    const hit = resolveCssVariable('var(--cms-color-primary)', vars);
    assert.equal(hit.tokenName, '--cms-color-primary');
    assert.equal(hit.resolved, '#4f46e5');

    const miss = resolveCssVariable('var(--cms-missing, #000)', vars);
    assert.equal(miss.tokenName, '--cms-missing');
    assert.equal(miss.resolved, '#000');
});

test('buildCascadeEntries attributes origins, marks overridden declarations, and attaches browser-computed evidence', () => {
    const block = {
        id: 'blk-1',
        type: 'heading',
        data: {
            style: {
                base: { normal: { font_size: '24px', text_color: 'var(--cms-color-primary)' } },
                mobile: { normal: { font_size: '18px' } },
            },
        },
    };
    const entries = buildCascadeEntries(
        block,
        'mobile',
        'normal',
        { 'font-size': '18px', color: 'rgb(79, 70, 229)' },
        { '--cms-color-primary': '#4f46e5' },
    );

    const baseFont = entries.find((e) => e.cssProperty === 'font-size' && e.breakpoint === 'base');
    const mobFont = entries.find((e) => e.cssProperty === 'font-size' && e.breakpoint === 'mobile');
    const colorEntry = entries.find((e) => e.cssProperty === 'color');

    assert.equal(baseFont?.overridden, true);
    assert.equal(mobFont?.overridden, false);
    assert.equal(mobFont?.origin, 'Mobile Override');
    assert.equal(mobFont?.verifiedByBrowser, true);
    assert.equal(colorEntry?.origin, 'Global Design Token');
    assert.equal(colorEntry?.resolvedValue, '#4f46e5');
});
