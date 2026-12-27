import type { ProTemplateDefinition } from './types';

export const SECTION_TEMPLATE_CATEGORIES = [
    'All',
    'Hero',
    'Features',
    'Pricing',
    'Testimonials',
    'FAQ',
    'CTA',
] as const;

export type SectionTemplateCategory = (typeof SECTION_TEMPLATE_CATEGORIES)[number];

export const CURATED_SECTION_TEMPLATES: ProTemplateDefinition[] = [
    {
        slug: 'curated-hero-split',
        kind: 'blocks',
        category: 'Hero',
        name: 'Split Hero with CTA',
        description: 'Responsive headline, supporting copy, and primary call to action.',
        requires_product: '',
        product_slug: '',
        licensed: true,
        blocks: [
            {
                type: 'hero',
                data: {
                    heading: 'Build faster with a visual design system',
                    subheading: 'Create responsive landing pages with reusable components and zero code.',
                    cta_label: 'Get Started',
                    cta_url: '#contact',
                },
            },
        ],
    },
    {
        slug: 'curated-hero-centered',
        kind: 'blocks',
        category: 'Hero',
        name: 'Centered Editorial Hero',
        description: 'Clean centered headline and lead paragraph with generous spacing.',
        requires_product: '',
        product_slug: '',
        licensed: true,
        blocks: [
            {
                type: 'heading',
                data: {
                    heading: 'Modern publishing, simplified',
                    level: 'h1',
                    style: { base: { normal: { alignment: 'center', font_size: 'clamp(2rem, 1.5rem + 2.5vw, 3.5rem)', text_wrap: 'balance' } } },
                },
            },
            {
                type: 'text',
                data: {
                    content: '<p>Launch campaigns, product pages, and documentation in minutes with full design control.</p>',
                    style: { base: { normal: { alignment: 'center', max_width: '640px', margin_left: 'auto', margin_right: 'auto' } } },
                },
            },
        ],
    },
    {
        slug: 'curated-features-grid',
        kind: 'blocks',
        category: 'Features',
        name: 'Three-Column Feature Grid',
        description: 'Responsive 3-column feature grid that stacks cleanly on mobile.',
        requires_product: '',
        product_slug: '',
        licensed: true,
        blocks: [
            {
                type: 'heading',
                data: { heading: 'Everything your team needs', level: 'h2' },
            },
            {
                type: 'grid',
                data: {
                    columns: 'repeat(auto-fit, minmax(min(100%, 240px), 1fr))',
                    gap: '1.5rem',
                    blocks: [
                        { type: 'callout', data: { title: 'Visual Editing', body: 'Resize, reorder, and style directly on the live canvas.' } },
                        { type: 'callout', data: { title: 'Design Tokens', body: 'Synchronize colors, spacing, and typography globally.' } },
                        { type: 'callout', data: { title: 'Reusable Components', body: 'Update a master component once and sync every instance.' } },
                    ],
                },
            },
        ],
    },
    {
        slug: 'curated-features-alternating',
        kind: 'blocks',
        category: 'Features',
        name: 'Two-Column Feature Split',
        description: 'Balanced two-column layout for product highlights and key benefits.',
        requires_product: '',
        product_slug: '',
        licensed: true,
        blocks: [
            {
                type: 'columns',
                data: {
                    columns: [
                        { blocks: [{ type: 'heading', data: { heading: 'Designed for speed', level: 'h3' } }, { type: 'text', data: { content: '<p>Server-rendered HTML with scoped CSS ensures fast page loads everywhere.</p>' } }] },
                        { blocks: [{ type: 'callout', data: { title: '99+ Performance', body: 'Zero client runtime overhead on published pages.' } }] },
                    ],
                },
            },
        ],
    },
    {
        slug: 'curated-pricing-tiers',
        kind: 'blocks',
        category: 'Pricing',
        name: 'Three-Tier Pricing Comparison',
        description: 'Starter, Pro (featured), and Enterprise pricing cards with billing toggle.',
        requires_product: '',
        product_slug: '',
        licensed: true,
        blocks: [
            {
                type: 'heading',
                data: { heading: 'Simple, transparent pricing', level: 'h2', style: { base: { normal: { alignment: 'center' } } } },
            },
            {
                type: 'pricing_table',
                data: {
                    plans: [
                        { name: 'Starter', price: '$29', period: '/mo', features: "1 Site\nCore Blocks\nEmail Support", cta_label: 'Start Free', cta_url: '#signup', featured: false },
                        { name: 'Pro', price: '$79', period: '/mo', features: "5 Sites\nAll Pro Blocks\nPriority Support", cta_label: 'Choose Pro', cta_url: '#signup', featured: true },
                        { name: 'Enterprise', price: '$199', period: '/mo', features: "Unlimited Sites\nCustom SLA\nDedicated Engineer", cta_label: 'Contact Sales', cta_url: '#contact', featured: false },
                    ],
                },
            },
        ],
    },
    {
        slug: 'curated-testimonials-grid',
        kind: 'blocks',
        category: 'Testimonials',
        name: 'Customer Testimonial Grid',
        description: 'Two-column social proof quotes from verified customers.',
        requires_product: '',
        product_slug: '',
        licensed: true,
        blocks: [
            {
                type: 'heading',
                data: { heading: 'Trusted by modern teams', level: 'h2' },
            },
            {
                type: 'grid',
                data: {
                    columns: 'repeat(auto-fit, minmax(min(100%, 280px), 1fr))',
                    gap: '1.5rem',
                    blocks: [
                        { type: 'quote', data: { quote: 'We cut landing-page launch time from days to under an hour.', author: 'Maya Lin, VP of Marketing' } },
                        { type: 'quote', data: { quote: 'The responsive controls and design tokens keep every page on-brand.', author: 'Daniel Ortiz, Design Lead' } },
                    ],
                },
            },
        ],
    },
    {
        slug: 'curated-faq-accordion',
        kind: 'blocks',
        category: 'FAQ',
        name: 'Accordion FAQ Section',
        description: 'Expandable frequently asked questions with accessible keyboard controls.',
        requires_product: '',
        product_slug: '',
        licensed: true,
        blocks: [
            {
                type: 'heading',
                data: { heading: 'Frequently asked questions', level: 'h2' },
            },
            {
                type: 'accordion',
                data: {
                    items: [
                        { title: 'Can I edit pages without writing code?', content: 'Yes. Every layout, style, and component can be edited visually on the canvas.' },
                        { title: 'Are pages responsive on mobile?', content: 'Yes. Desktop, Tablet, and Mobile overrides are independently configurable.' },
                    ],
                },
            },
        ],
    },
    {
        slug: 'curated-cta-centered',
        kind: 'blocks',
        category: 'CTA',
        name: 'Centered Call to Action',
        description: 'High-contrast conversion banner with primary action button.',
        requires_product: '',
        product_slug: '',
        licensed: true,
        blocks: [
            {
                type: 'cta',
                data: {
                    heading: 'Ready to launch your next site?',
                    body: 'Start building with reusable components and responsive layouts today.',
                    button_label: 'Start Building',
                    button_url: '#signup',
                },
            },
        ],
    },
];

export function filterSectionTemplates(
    templates: ProTemplateDefinition[],
    category: SectionTemplateCategory,
): ProTemplateDefinition[] {
    if (category === 'All') return templates;
    return templates.filter((t) => (t.category ?? '').toLowerCase() === category.toLowerCase());
}
