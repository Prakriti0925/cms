import test from 'node:test';
import assert from 'node:assert/strict';
import {
    THEME_PRESETS,
    applyThemePreset,
    exportDesignSystemJson,
    importDesignSystemJson,
} from './designSystemEngine.ts';

test('applies light and dark theme presets while preserving custom tokens', () => {
    const base = {
        ...THEME_PRESETS[0].tokens,
        colors: { ...THEME_PRESETS[0].tokens.colors, brand_custom: '#ff00aa' },
    };
    const dark = applyThemePreset(base, 'midnight-dark');
    assert.equal(dark.colors.background, '#090d16');
    assert.equal(dark.colors.primary, '#6366f1');
    assert.equal(dark.colors.brand_custom, '#ff00aa');
});

test('exportDesignSystemJson and importDesignSystemJson round-trip and reject malicious CSS', () => {
    const json = exportDesignSystemJson(THEME_PRESETS[0].tokens);
    const imported = importDesignSystemJson(json);
    assert.ok(imported);
    assert.equal(imported.colors.primary, '#2563eb');
    assert.equal(imported.colors.info, '#0284c7');

    const malicious = JSON.stringify({
        colors: { evil: '#fff; } body { display: none }', ok: '#111111' },
    });
    const sanitized = importDesignSystemJson(malicious);
    assert.ok(sanitized);
    assert.equal('evil' in sanitized.colors, false);
    assert.equal(sanitized.colors.ok, '#111111');
    assert.equal(importDesignSystemJson('not-json'), null);
});
