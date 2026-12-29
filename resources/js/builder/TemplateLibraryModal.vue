<script setup lang="ts">
import { computed, ref } from 'vue';
import type { ProTemplateDefinition } from './types';
import {
    CURATED_SECTION_TEMPLATES,
    SECTION_TEMPLATE_CATEGORIES,
    filterSectionTemplates,
    type SectionTemplateCategory,
} from './sectionTemplates';

const props = defineProps<{
    open: boolean;
    templates: ProTemplateDefinition[];
    marketplaceUrl?: string;
    marketplaceBrowserUrl?: string;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'insert', template: ProTemplateDefinition): void;
}>();

const activeTab = ref<'blocks' | 'pages' | 'templates'>('blocks');
const selectedSectionCategory = ref<SectionTemplateCategory>('All');

const allTemplates = computed<ProTemplateDefinition[]>(() => [
    ...CURATED_SECTION_TEMPLATES,
    ...props.templates,
]);

const tabs: Array<{ key: 'blocks' | 'pages' | 'templates'; label: string }> = [
    { key: 'blocks', label: 'Sections' },
    { key: 'pages', label: 'Pages' },
    { key: 'templates', label: 'Layouts' },
];

const blockLabels: Record<string, string> = {
    accordion: 'FAQ',
    buttons: 'Buttons',
    callout: 'Card',
    columns: 'Columns',
    countdown: 'Countdown',
    cta: 'Call to action',
    divider: 'Divider',
    form: 'Form',
    grid: 'Grid',
    heading: 'Heading',
    hero: 'Hero',
    list: 'List',
    loop_grid: 'Post grid',
    map_embed: 'Map',
    meta_bar: 'Post meta',
    pricing_table: 'Pricing',
    quote: 'Quote',
    site_title: 'Site title',
    social_share: 'Social share',
    stat_counter: 'Metric',
    table: 'Table',
    text: 'Text',
};

const visibleTemplates = computed(() => {
    const byKind = allTemplates.value.filter((template) => template.kind === activeTab.value);
    if (activeTab.value === 'blocks') {
        return filterSectionTemplates(byKind, selectedSectionCategory.value);
    }
    return byKind;
});

function countFor(kind: 'blocks' | 'pages' | 'templates'): number {
    return allTemplates.value.filter((template) => template.kind === kind).length;
}

function productUrl(template: ProTemplateDefinition): string {
    const browserUrl = (props.marketplaceBrowserUrl ?? '').replace(/\/+$/, '');
    if (browserUrl) {
        return `${browserUrl}?product=${encodeURIComponent(template.product_slug)}`;
    }

    const marketplaceUrl = (props.marketplaceUrl ?? '').replace(/\/+$/, '');

    return `${marketplaceUrl}/products/${template.product_slug}`;
}

function blockSummary(template: ProTemplateDefinition): string[] {
    const labels: string[] = [];
    for (const block of template.blocks) {
        const label = blockLabels[block.type] ?? block.type.replace(/_/g, ' ');
        if (!labels.includes(label)) labels.push(label);
    }
    return labels.slice(0, 3);
}
</script>

<template>
    <div v-if="open" style="position: fixed; inset: 0; z-index: 9999; background: rgba(0, 0, 0, 0.65);">
        <div
            @click.self="emit('close')"
            style="display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; padding: 1.5rem;"
        >
            <div
                class="rounded-xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-900"
                style="width: 100%; max-width: 58rem; max-height: 88vh; display: flex; flex-direction: column; overflow: hidden;"
            >
                <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-700" style="padding: 1rem 1.25rem; flex-shrink: 0;">
                    <div>
                        <div class="flex items-center" style="gap: 0.5rem;">
                            <h3 class="text-sm font-bold" style="margin: 0;">Template Library</h3>
                            <span class="rounded bg-amber-500 text-[10px] font-bold uppercase text-gray-950" style="padding: 0.15rem 0.45rem;">PRO</span>
                        </div>
                        <p class="text-[11px] text-gray-500" style="margin: 0.25rem 0 0;">Production-ready sections, pages and layouts. Insert, then edit every block.</p>
                    </div>
                    <button type="button" @click="emit('close')" class="text-lg leading-none text-gray-400 hover:text-gray-700" style="padding: 0.25rem 0.5rem;">&times;</button>
                </div>

                <div class="flex items-center border-b border-gray-200 dark:border-gray-700" style="gap: 0.35rem; padding: 0.65rem 1.25rem; flex-shrink: 0; overflow-x: auto;">
                    <button
                        v-for="tab in tabs"
                        :key="tab.key"
                        type="button"
                        @click="activeTab = tab.key"
                        :class="activeTab === tab.key ? 'bg-primary-600 text-white' : 'text-gray-600 dark:text-gray-300'"
                        class="rounded text-xs font-medium"
                        style="padding: 0.35rem 0.75rem; white-space: nowrap;"
                    >
                        {{ tab.label }}
                        <span style="opacity: 0.7; margin-left: 0.25rem;">{{ countFor(tab.key) }}</span>
                    </button>

                    <a
                        v-if="marketplaceBrowserUrl"
                        :href="marketplaceBrowserUrl"
                        target="_blank"
                        rel="noopener"
                        class="text-xs font-semibold text-primary-600 underline"
                        style="margin-left: auto; white-space: nowrap;"
                    >
                        Browse all Pro products
                    </a>
                </div>

                <div
                    v-if="activeTab === 'blocks'"
                    class="flex flex-wrap items-center gap-1.5 border-b border-gray-200 bg-gray-50/70 px-5 py-2 dark:border-gray-700 dark:bg-gray-800/50"
                >
                    <button
                        v-for="cat in SECTION_TEMPLATE_CATEGORIES"
                        :key="cat"
                        type="button"
                        :data-section-cat="cat"
                        @click="selectedSectionCategory = cat"
                        :class="selectedSectionCategory === cat
                            ? 'bg-primary-600 text-white'
                            : 'bg-white text-gray-600 hover:bg-gray-100 dark:bg-gray-900 dark:text-gray-300'"
                        class="rounded-full border border-gray-200 px-2.5 py-0.5 text-[11px] font-semibold dark:border-gray-700"
                    >
                        {{ cat }}
                    </button>
                </div>

                <div style="padding: 1.25rem; overflow-y: auto;">
                    <div v-if="visibleTemplates.length === 0" class="text-center text-sm text-gray-500" style="padding: 3rem 1rem;">
                        No templates available in this category yet.
                    </div>

                    <div v-else style="display: grid; grid-template-columns: repeat(auto-fill, minmax(15.5rem, 1fr)); gap: 0.875rem;">
                        <article
                            v-for="template in visibleTemplates"
                            :key="template.slug"
                            class="rounded-lg border border-gray-200 dark:border-gray-700"
                            style="padding: 0.9rem; display: flex; flex-direction: column;"
                        >
                            <div class="flex items-start justify-between" style="gap: 0.5rem;">
                                <span class="text-xs font-semibold">{{ template.name }}</span>
                                <span
                                    v-if="template.licensed"
                                    class="rounded bg-emerald-500/15 text-[9px] font-bold text-emerald-600"
                                    style="padding: 0.125rem 0.4rem; white-space: nowrap;"
                                >
                                    LICENSED
                                </span>
                                <span
                                    v-else
                                    class="rounded bg-amber-500/20 text-[9px] font-bold text-amber-500"
                                    style="padding: 0.125rem 0.4rem; white-space: nowrap;"
                                >
                                    PRO
                                </span>
                            </div>

                            <p class="text-[11px] text-gray-500" style="margin: 0.45rem 0 0; line-height: 1.4;">{{ template.description }}</p>

                            <div class="flex flex-wrap" style="gap: 0.25rem; margin-top: 0.6rem;">
                                <span
                                    v-for="label in blockSummary(template)"
                                    :key="label"
                                    class="rounded border border-gray-200 dark:border-gray-700 text-[10px] text-gray-500"
                                    style="padding: 0.1rem 0.35rem;"
                                >
                                    {{ label }}
                                </span>
                            </div>

                            <div class="flex items-center" style="gap: 0.5rem; margin-top: 0.75rem; padding-top: 0.65rem; border-top: 1px solid rgba(148, 163, 184, 0.2);">
                                <span class="text-[10px] text-gray-400">{{ template.blocks.length }} {{ template.blocks.length === 1 ? 'block' : 'blocks' }}</span>

                                <button
                                    v-if="template.licensed"
                                    type="button"
                                    @click="emit('insert', template)"
                                    class="rounded bg-primary-600 text-[11px] font-semibold text-white"
                                    style="margin-left: auto; padding: 0.35rem 0.65rem;"
                                >
                                    Insert template
                                </button>

                                <a
                                    v-else-if="marketplaceBrowserUrl || marketplaceUrl"
                                    :href="productUrl(template)"
                                    target="_blank"
                                    rel="noopener"
                                    class="rounded border border-amber-500 text-[11px] font-semibold text-amber-600"
                                    style="margin-left: auto; padding: 0.35rem 0.65rem; white-space: nowrap;"
                                >
                                    Unlock Pro
                                </a>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
