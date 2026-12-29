import test from 'node:test';
import assert from 'node:assert/strict';
import {
    CURATED_DESIGN_PRESETS,
    createPresetFromBlock,
    applyPresetToBlockStyle,
    duplicatePreset,
    exportPresetsJson,
    importPresetsJson,
} from './stylePresetEngine.ts';

test('CURATED_DESIGN_PRESETS covers all 8 categories with hover and responsive overrides', () => {
    const categories = new Set(CURATED_DESIGN_PRESETS.map((p) => p.category));
    for (const cat of ['Buttons', 'Cards', 'Containers', 'Headings', 'Text', 'Images', 'Hero', 'Forms']) {
        assert.ok(categories.has(cat), `Missing category ${cat}`);
    }
    const btn = CURATED_DESIGN_PRESETS.find((p) => p.id === 'preset-btn-saas');
    assert.ok(btn?.style.base?.hover?.bg_color);
    assert.ok(btn?.style.mobile?.normal?.padding);
});

test('applyPresetToBlockStyle preserves local overrides when preserveLocal=true and merges hover/responsive', () => {
    const btn = CURATED_DESIGN_PRESETS.find((p) => p.id === 'preset-btn-saas');
    const existing = { base: { normal: { text_color: '#111111' } } };
    const merged = applyPresetToBlockStyle(existing, btn, true);
    assert.equal(merged.base.normal.text_color, '#111111');
    assert.equal(merged.base.normal.border_radius, '8px');
    assert.equal(merged.base.hover.bg_color, '#4338ca');
    assert.equal(merged.mobile.normal.width, '100%');
});

test('createPresetFromBlock, duplicatePreset, exportPresetsJson, and importPresetsJson reject malicious CSS', () => {
    const block = {
        id: 'b1',
        type: 'card',
        data: { style: { base: { normal: { padding: '24px', border_radius: '12px' } } } },
    };
    const created = createPresetFromBlock(block, 'My Card', 'Cards', 'global');
    const dup = duplicatePreset(created);
    assert.notEqual(created.id, dup.id);
    assert.equal(dup.name, 'My Card (Copy)');

    const json = exportPresetsJson([created]);
    const okRes = importPresetsJson(json);
    assert.equal(okRes.ok, true);
    if (okRes.ok) assert.equal(okRes.presets[0].name, 'My Card');

    const badRes = importPresetsJson(JSON.stringify({
        presets: [{ name: 'Evil', style: { base: { normal: { bg_gradient: 'url(https://evil.com/x.png)' } } } }],
    }));
    assert.equal(badRes.ok, false);
});
