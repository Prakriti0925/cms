import test from 'node:test';
import assert from 'node:assert/strict';
import {
    CURATED_SECTION_TEMPLATES,
    SECTION_TEMPLATE_CATEGORIES,
    filterSectionTemplates,
} from './sectionTemplates.ts';

test('curated section templates cover all 6 commercial categories with valid blocks', () => {
    const required = ['Hero', 'Features', 'Pricing', 'Testimonials', 'FAQ', 'CTA'];
    for (const cat of required) {
        assert.ok(SECTION_TEMPLATE_CATEGORIES.includes(cat), `Missing category ${cat}`);
        const matches = filterSectionTemplates(CURATED_SECTION_TEMPLATES, cat);
        assert.ok(matches.length >= 1, `Expected at least 1 template in ${cat}`);
        for (const tpl of matches) {
            assert.equal(tpl.kind, 'blocks');
            assert.equal(tpl.licensed, true);
            assert.ok(Array.isArray(tpl.blocks) && tpl.blocks.length >= 1);
            for (const blk of tpl.blocks) {
                assert.equal(typeof blk.type, 'string');
                assert.ok(blk.type.length > 0);
            }
        }
    }
});

test('filterSectionTemplates returns all templates for All and filters deterministically', () => {
    const all = filterSectionTemplates(CURATED_SECTION_TEMPLATES, 'All');
    assert.equal(all.length, CURATED_SECTION_TEMPLATES.length);
    const heroes = filterSectionTemplates(CURATED_SECTION_TEMPLATES, 'Hero');
    assert.ok(heroes.length >= 2);
    assert.ok(heroes.every((t) => t.category === 'Hero'));
});
