import test from 'node:test';
import assert from 'node:assert/strict';
import {
    DEVICE_PRESETS,
    viewportForWidth,
    resolveStyleValue,
    getBreakpointOverrides,
    copyBreakpointStylesMap,
    compareBreakpointStyles,
} from './responsiveStyle.ts';
import { analyzeResponsiveBlock, analyzeResponsiveDocument } from './responsiveDiagnostics.ts';

test('DEVICE_PRESETS includes Desktop, Laptop, Tablet, Mobile, Small Mobile and viewportForWidth maps accurately', () => {
    const widths = DEVICE_PRESETS.map((p) => p.width);
    assert.deepEqual(widths, [1440, 1280, 768, 390, 320]);
    assert.equal(viewportForWidth(1440), 'desktop');
    assert.equal(viewportForWidth(1280), 'desktop');
    assert.equal(viewportForWidth(768), 'tablet');
    assert.equal(viewportForWidth(390), 'mobile');
    assert.equal(viewportForWidth(320), 'mobile');
});

test('responsive inheritance, overrides, copy, and comparison work across base/tablet/mobile', () => {
    const style = {
        base: { normal: { font_size: '24px', color: '#111827' } },
        tablet: { normal: { font_size: '20px' } },
        mobile: { normal: {} },
    };

    // Mobile inherits font_size from tablet and color from base
    const mobFont = resolveStyleValue(style, 'font_size', 'mobile', 'normal');
    assert.equal(mobFont.value, '20px');
    assert.equal(mobFont.source, 'inherited');
    assert.equal(mobFont.inheritedFrom, 'tablet');

    const mobColor = resolveStyleValue(style, 'color', 'mobile', 'normal');
    assert.equal(mobColor.value, '#111827');
    assert.equal(mobColor.inheritedFrom, 'base');

    assert.deepEqual(getBreakpointOverrides(style, 'tablet', 'normal'), ['font_size']);

    const copied = copyBreakpointStylesMap(style, 'base', 'mobile', 'normal');
    assert.deepEqual(copied, { font_size: '24px', color: '#111827' });

    const rows = compareBreakpointStyles(style, 'normal');
    assert.equal(rows.length, 2);
    assert.equal(rows[0].prop, 'color');
    assert.equal(rows[1].prop, 'font_size');
});

test('responsiveDiagnostics detects overflow, excessive mobile padding, oversized typography, grid overflow, and touch targets', () => {
    const block = {
        id: 'blk-1',
        type: 'button',
        data: {
            style: {
                base: {
                    normal: {
                        width: '600px',
                        padding_left: '64px',
                        font_size: '56px',
                        grid_columns: 'repeat(4, minmax(0, 1fr))',
                        height: '30px',
                    },
                },
            },
        },
    };

    const issues = analyzeResponsiveBlock(block, 390, 'mobile');
    const categories = issues.map((i) => i.category);
    assert.ok(categories.includes('overflow'));
    assert.ok(categories.includes('padding'));
    assert.ok(categories.includes('typography'));
    assert.ok(categories.includes('grid'));
    assert.ok(categories.includes('touch-target'));
    assert.ok(issues.every((i) => i.safeFix && i.safeFix.prop && i.safeFix.value));

    const docIssues = analyzeResponsiveDocument([block], 390, 'mobile');
    assert.equal(docIssues.length, issues.length);
});
