<?php

declare(strict_types=1);

namespace App\PageBuilder;

use App\Licensing\LicenseManager;

/**
 * Built-in commercial template library. Each entry is a real block payload
 * that can be inserted into the builder, not just a marketplace link.
 */
class ProTemplateLibrary
{
    public const PACK_PRODUCT = 'pro-blocks-pack';

    public function __construct(
        private readonly BlockRegistry $blocks,
        private readonly LicenseManager $licenses,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $entitled = $this->licenses->entitledProductSlugs();
        $templates = $this->templates();

        foreach ($templates as &$template) {
            $template['licensed'] = in_array(self::PACK_PRODUCT, $entitled, true)
                || in_array($template['product_slug'], $entitled, true);
        }
        unset($template);

        return $templates;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function templates(): array
    {
        return [
            [
                'slug' => 'hero-split-banner',
                'name' => 'Hero Split Banner',
                'kind' => 'blocks',
                'description' => 'Conversion-focused hero with a supporting split section.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'hero-split-banner',
                'blocks' => [
                    $this->block('hero', [
                        'eyebrow' => 'Launch faster',
                        'heading' => 'Design once. Launch everywhere.',
                        'subheading' => 'A conversion-ready hero built for teams that ship fast.',
                        'cta_label' => 'Start building',
                        'cta_url' => '/pricing',
                    ]),
                    $this->block('columns', [
                        'layout' => '50_50',
                        'columns' => [
                            ['blocks' => [
                                $this->block('heading', ['heading' => 'Everything your site needs', 'level' => 'h2']),
                                $this->block('text', ['body' => '<p>Compose pages with flexible blocks, global styles and reusable templates.</p>']),
                            ]],
                            ['blocks' => [
                                $this->block('quote', ['quote' => 'The fastest way to go from idea to launch.', 'citation' => 'Product team']),
                            ]],
                        ],
                    ]),
                ],
            ],
            [
                'slug' => 'pricing-comparison',
                'name' => 'Pricing Comparison',
                'kind' => 'blocks',
                'description' => 'Pricing table plus a detailed plan comparison.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'pricing-comparison',
                'blocks' => [
                    $this->block('heading', ['heading' => 'Simple, transparent pricing', 'level' => 'h2']),
                    $this->block('pricing_table', [
                        'plans' => [
                            ['name' => 'Starter', 'monthly_price' => '29', 'annual_price' => '24', 'popular' => false, 'features' => ['1 site', 'Core blocks', 'Community support'], 'cta_label' => 'Start free', 'cta_url' => '/pricing'],
                            ['name' => 'Studio', 'monthly_price' => '79', 'annual_price' => '64', 'popular' => true, 'features' => ['Unlimited sites', 'Pro blocks pack', 'Priority support'], 'cta_label' => 'Choose Studio', 'cta_url' => '/pricing'],
                            ['name' => 'Agency', 'monthly_price' => '149', 'annual_price' => '119', 'popular' => false, 'features' => ['Client workspaces', 'Template library', 'Dedicated support'], 'cta_label' => 'Choose Agency', 'cta_url' => '/pricing'],
                        ],
                    ]),
                    $this->block('table', [
                        'headers' => ['Feature', 'Starter', 'Studio', 'Agency'],
                        'rows' => [
                            ['Visual builder', 'Yes', 'Yes', 'Yes'],
                            ['Pro templates', 'No', 'Yes', 'Yes'],
                            ['Client workspaces', 'No', 'No', 'Yes'],
                        ],
                    ]),
                ],
            ],
            [
                'slug' => 'testimonial-grid',
                'name' => 'Testimonial Grid',
                'kind' => 'blocks',
                'description' => 'Three-column social proof grid with a section heading.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'testimonial-grid',
                'blocks' => [
                    $this->block('heading', ['heading' => 'Trusted by growing teams', 'level' => 'h2']),
                    $this->block('grid', [
                        'columns' => 'repeat(3, minmax(0, 1fr))',
                        'blocks' => [
                            $this->block('quote', ['quote' => 'We launched our new site in a single afternoon.', 'citation' => 'Maya — Northstar']),
                            $this->block('quote', ['quote' => 'The editor is fast, flexible and genuinely enjoyable.', 'citation' => 'Ravi — Fieldwork']),
                            $this->block('quote', ['quote' => 'Our content team finally owns the website.', 'citation' => 'Elena — Orbit']),
                        ],
                    ]),
                ],
            ],
            [
                'slug' => 'faq-accordion',
                'name' => 'FAQ Accordion',
                'kind' => 'blocks',
                'description' => 'Answer common objections with a clean, expandable FAQ.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'faq-accordion',
                'blocks' => [
                    $this->block('heading', ['heading' => 'Frequently asked questions', 'level' => 'h2']),
                    $this->block('accordion', [
                        'items' => [
                            ['title' => 'Can I use my own theme?', 'open' => true, 'blocks' => [$this->block('text', ['body' => '<p>Yes. Templates output standard block markup that works with the included theme system.</p>'])]],
                            ['title' => 'Do templates work on mobile?', 'open' => false, 'blocks' => [$this->block('text', ['body' => '<p>Every template is responsive and can be refined per breakpoint in the builder.</p>'])]],
                            ['title' => 'Can I edit every element?', 'open' => false, 'blocks' => [$this->block('text', ['body' => '<p>Absolutely. Inserted templates are real blocks you can edit, arrange and style.</p>'])]],
                        ],
                    ]),
                ],
            ],
            [
                'slug' => 'feature-cards',
                'name' => 'Feature Cards',
                'kind' => 'blocks',
                'description' => 'Three feature highlights arranged as a responsive grid.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'feature-cards',
                'blocks' => [
                    $this->block('heading', ['heading' => 'Built for the way you work', 'level' => 'h2']),
                    $this->block('grid', [
                        'columns' => 'repeat(3, minmax(0, 1fr))',
                        'blocks' => [
                            $this->block('callout', ['variant' => 'info', 'title' => 'Visual editing', 'body' => '<p>Drag, drop and refine blocks directly on the canvas.</p>']),
                            $this->block('callout', ['variant' => 'success', 'title' => 'Reusable content', 'body' => '<p>Save sections as templates and reuse them across pages.</p>']),
                            $this->block('callout', ['variant' => 'warning', 'title' => 'Publish with confidence', 'body' => '<p>Draft previews and revision history keep every change safe.</p>']),
                        ],
                    ]),
                ],
            ],
            [
                'slug' => 'newsletter-cta',
                'name' => 'Newsletter CTA',
                'kind' => 'blocks',
                'description' => 'A focused newsletter signup section with supporting copy.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'newsletter-cta',
                'blocks' => [
                    $this->block('heading', ['heading' => 'Get ideas worth reading', 'level' => 'h2']),
                    $this->block('text', ['body' => '<p>One practical email each month. No noise, no spam.</p>']),
                    $this->block('cta', ['heading' => 'Join the newsletter', 'description' => 'Fresh product and publishing ideas, straight to your inbox.', 'button_label' => 'Subscribe', 'button_url' => '/contact']),
                ],
            ],
            [
                'slug' => 'agency-homepage',
                'name' => 'Agency Homepage',
                'kind' => 'pages',
                'description' => 'Complete agency front page with services, proof and CTA.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'agency-homepage',
                'blocks' => [
                    $this->block('hero', ['eyebrow' => 'Independent creative studio', 'heading' => 'Brands that feel inevitable.', 'subheading' => 'Strategy, design and build for teams ready to grow.', 'cta_label' => 'Start a project', 'cta_url' => '/contact']),
                    $this->block('grid', ['columns' => 'repeat(3, minmax(0, 1fr))', 'blocks' => [
                        $this->block('callout', ['variant' => 'info', 'title' => 'Brand systems', 'body' => '<p>Clear identities designed to scale across every channel.</p>']),
                        $this->block('callout', ['variant' => 'success', 'title' => 'Web design', 'body' => '<p>Fast, flexible sites focused on conversion and clarity.</p>']),
                        $this->block('callout', ['variant' => 'warning', 'title' => 'Build & launch', 'body' => '<p>Clean implementation with a content workflow your team owns.</p>']),
                    ]]),
                    $this->block('columns', ['layout' => '50_50', 'columns' => [
                        ['blocks' => [$this->block('heading', ['heading' => 'Good work, plainly made', 'level' => 'h2']), $this->block('text', ['body' => '<p>We partner closely with founders and marketing teams to turn ambitious ideas into clear digital experiences.</p>'])]],
                        ['blocks' => [$this->block('quote', ['quote' => 'They translated our vision into a site we are proud to share.', 'citation' => 'Agency client'])]],
                    ]]),
                    $this->block('cta', ['heading' => 'Have a project in mind?', 'description' => 'Tell us what you are building and where you want it to go.', 'button_label' => 'Book an intro call', 'button_url' => '/contact']),
                ],
            ],
            [
                'slug' => 'saas-landing-page',
                'name' => 'SaaS Landing Page',
                'kind' => 'pages',
                'description' => 'Landing page with metrics, pricing and conversion sections.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'saas-landing-page',
                'blocks' => [
                    $this->block('hero', ['eyebrow' => 'The workflow platform', 'heading' => 'Ship better customer experiences.', 'subheading' => 'Bring requests, approvals and delivery into one calm workspace.', 'cta_label' => 'Try it free', 'cta_url' => '/pricing']),
                    $this->block('grid', ['columns' => 'repeat(3, minmax(0, 1fr))', 'blocks' => [
                        $this->block('stat_counter', ['mode' => 'counter', 'target' => 42, 'suffix' => '%', 'label' => 'Faster delivery']),
                        $this->block('stat_counter', ['mode' => 'counter', 'target' => 12, 'suffix' => 'k+', 'label' => 'Teams onboarded']),
                        $this->block('stat_counter', ['mode' => 'counter', 'target' => 99, 'suffix' => '.9%', 'label' => 'Uptime']),
                    ]]),
                    $this->block('pricing_table'),
                    $this->block('accordion', ['items' => [
                        ['title' => 'Is there a free trial?', 'open' => true, 'blocks' => [$this->block('text', ['body' => '<p>Yes, every plan includes a trial with no card required.</p>'])]],
                        ['title' => 'Can I change plans later?', 'open' => false, 'blocks' => [$this->block('text', ['body' => '<p>You can upgrade or downgrade at any time.</p>'])]],
                    ]]),
                    $this->block('cta', ['heading' => 'Ready to simplify your work?', 'description' => 'Start your trial today and invite your team in minutes.', 'button_label' => 'Start free trial', 'button_url' => '/pricing']),
                ],
            ],
            [
                'slug' => 'product-launch',
                'name' => 'Product Launch',
                'kind' => 'pages',
                'description' => 'Launch page with urgency, product proof and a clear CTA.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'product-launch',
                'blocks' => [
                    $this->block('hero', ['eyebrow' => 'Now available', 'heading' => 'Meet the newest way to launch.', 'subheading' => 'A focused release page for your next product or feature.', 'cta_label' => 'Get early access', 'cta_url' => '/contact']),
                    $this->block('countdown', ['mode' => 'fixed', 'target_datetime' => '2027-01-15T09:00:00+00:00', 'expired_message' => 'Launch day is here.']),
                    $this->block('grid', ['columns' => 'repeat(3, minmax(0, 1fr))', 'blocks' => [
                        $this->block('callout', ['variant' => 'info', 'title' => 'Fast setup', 'body' => '<p>Connect the essentials and go live in minutes.</p>']),
                        $this->block('callout', ['variant' => 'success', 'title' => 'Built to share', 'body' => '<p>Every page is responsive and ready for paid traffic.</p>']),
                        $this->block('callout', ['variant' => 'warning', 'title' => 'Launch support', 'body' => '<p>Get practical help from our team when you need it.</p>']),
                    ]]),
                    $this->block('cta', ['heading' => 'Be first in line', 'description' => 'Join the list and get early access to the launch.', 'button_label' => 'Request access', 'button_url' => '/contact']),
                ],
            ],
            [
                'slug' => 'about-team',
                'name' => 'About & Team',
                'kind' => 'pages',
                'description' => 'An about page with story, values and team presence.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'about-team',
                'blocks' => [
                    $this->block('heading', ['heading' => 'People behind the product', 'level' => 'h1']),
                    $this->block('columns', ['layout' => '50_50', 'columns' => [
                        ['blocks' => [$this->block('text', ['body' => '<p>We are a small, focused team building tools that make publishing better.</p>'])]],
                        ['blocks' => [$this->block('quote', ['quote' => 'Thoughtful software should feel quiet, capable and dependable.', 'citation' => 'Our founding principle'])]],
                    ]]),
                    $this->block('grid', ['columns' => 'repeat(3, minmax(0, 1fr))', 'blocks' => [
                        $this->block('callout', ['variant' => 'info', 'title' => 'Maya Chen', 'body' => '<p>Co-founder, Product</p>']),
                        $this->block('callout', ['variant' => 'success', 'title' => 'Ravi Shah', 'body' => '<p>Co-founder, Engineering</p>']),
                        $this->block('callout', ['variant' => 'warning', 'title' => 'Elena Costa', 'body' => '<p>Head of Design</p>']),
                    ]]),
                    $this->block('cta', ['heading' => 'Want to work with us?', 'description' => 'We are always interested in thoughtful people.', 'button_label' => 'Get in touch', 'button_url' => '/contact']),
                ],
            ],
            [
                'slug' => 'contact-map',
                'name' => 'Contact & Map',
                'kind' => 'pages',
                'description' => 'Contact page combining a form, message and office location.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'contact-map',
                'blocks' => [
                    $this->block('heading', ['heading' => 'Let’s talk', 'level' => 'h1']),
                    $this->block('text', ['body' => '<p>Tell us a little about your project and we will get back to you within two working days.</p>']),
                    $this->block('columns', ['layout' => '50_50', 'columns' => [
                        ['blocks' => [$this->block('form', ['form_key' => 'contact', 'heading' => 'Send a message', 'submit_label' => 'Send message'])]],
                        ['blocks' => [$this->block('map_embed', ['title' => 'Our office', 'lat' => '37.7749', 'lng' => '-122.4194', 'zoom' => 13])]],
                    ]]),
                ],
            ],
            [
                'slug' => 'case-study',
                'name' => 'Case Study',
                'kind' => 'pages',
                'description' => 'Story-led case study with challenge, outcome and results.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'case-study',
                'blocks' => [
                    $this->block('hero', ['eyebrow' => 'Case study', 'heading' => 'How Northstar rebuilt its digital home.', 'subheading' => 'A calmer publishing workflow and a faster, more confident website.', 'cta_label' => 'Read the story', 'cta_url' => '#story']),
                    $this->block('grid', ['columns' => 'repeat(3, minmax(0, 1fr))', 'blocks' => [
                        $this->block('stat_counter', ['target' => 64, 'suffix' => '%', 'label' => 'Faster publishing']),
                        $this->block('stat_counter', ['target' => 3, 'suffix' => 'x', 'label' => 'More organic traffic']),
                        $this->block('stat_counter', ['target' => 18, 'suffix' => ' hrs', 'label' => 'Saved each week']),
                    ]]),
                    $this->block('columns', ['layout' => '50_50', 'columns' => [
                        ['blocks' => [$this->block('heading', ['heading' => 'The challenge', 'level' => 'h2']), $this->block('text', ['body' => '<p>The team needed to move quickly without losing control of quality, consistency or performance.</p>'])]],
                        ['blocks' => [$this->block('heading', ['heading' => 'The outcome', 'level' => 'h2']), $this->block('text', ['body' => '<p>Reusable templates and a clear editing flow brought every team onto the same page.</p>'])]],
                    ]]),
                    $this->block('quote', ['quote' => 'We finally have a website we can change as fast as we think.', 'citation' => 'Northstar marketing lead']),
                    $this->block('cta', ['heading' => 'Write your next success story', 'description' => 'Start with a flexible page system built for teams.', 'button_label' => 'Start a project', 'button_url' => '/contact']),
                ],
            ],
            [
                'slug' => 'global-header',
                'name' => 'Global Header',
                'kind' => 'templates',
                'description' => 'Reusable site header with title and primary links.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'global-header',
                'blocks' => [
                    $this->block('grid', ['columns' => '1fr 2fr', 'blocks' => [
                        $this->block('site_title', ['heading' => '{{ site.name }}']),
                        $this->block('buttons', ['buttons' => [
                            ['label' => 'Home', 'url' => '/', 'variant' => 'outline'],
                            ['label' => 'About', 'url' => '/about', 'variant' => 'outline'],
                            ['label' => 'Contact', 'url' => '/contact', 'variant' => 'primary'],
                        ]]),
                    ]]),
                ],
            ],
            [
                'slug' => 'global-footer',
                'name' => 'Global Footer',
                'kind' => 'templates',
                'description' => 'Reusable footer with three link groups and a sign-off.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'global-footer',
                'blocks' => [
                    $this->block('divider'),
                    $this->block('grid', ['columns' => 'repeat(3, minmax(0, 1fr))', 'blocks' => [
                        $this->block('list', ['items' => ['Pages', 'Blog', 'Contact'], 'ordered' => false]),
                        $this->block('list', ['items' => ['Privacy', 'Terms', 'Accessibility'], 'ordered' => false]),
                        $this->block('list', ['items' => ['Twitter / X', 'LinkedIn', 'Instagram'], 'ordered' => false]),
                    ]]),
                    $this->block('text', ['body' => '<p>© {{ site.name }}. Built with care.</p>']),
                ],
            ],
            [
                'slug' => 'single-post-layout',
                'name' => 'Single Post Layout',
                'kind' => 'templates',
                'description' => 'Article layout with title, metadata, sharing and body copy.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'single-post-layout',
                'blocks' => [
                    $this->block('heading', ['heading' => '{{ post.title }}', 'level' => 'h1']),
                    $this->block('meta_bar'),
                    $this->block('social_share'),
                    $this->block('text', ['body' => '<p>Start writing your article here. Add headings, media and quotes as needed.</p>']),
                ],
            ],
            [
                'slug' => 'blog-archive',
                'name' => 'Blog Archive',
                'kind' => 'templates',
                'description' => 'Blog index with heading and an automatic post grid.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'blog-archive',
                'blocks' => [
                    $this->block('heading', ['heading' => 'Latest thinking', 'level' => 'h1']),
                    $this->block('loop_grid', ['source' => 'posts', 'limit' => 6, 'columns' => 3, 'empty_message' => 'No posts published yet.']),
                ],
            ],
            [
                'slug' => 'exit-intent-popup',
                'name' => 'Exit-Intent Popup',
                'kind' => 'templates',
                'description' => 'A focused offer panel for campaigns and lead capture.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => 'exit-intent-popup',
                'blocks' => [
                    $this->block('heading', ['heading' => 'Before you go…', 'level' => 'h2']),
                    $this->block('text', ['body' => '<p>Get our practical guide to launching a better website.</p>']),
                    $this->block('buttons', ['buttons' => [
                        ['label' => 'Send me the guide', 'url' => '/contact', 'variant' => 'primary'],
                        ['label' => 'No thanks', 'url' => '#', 'variant' => 'outline'],
                    ]]),
                ],
            ],
            [
                'slug' => '404-page',
                'name' => '404 Page',
                'kind' => 'templates',
                'description' => 'Friendly not-found page with helpful recovery links.',
                'requires_product' => self::PACK_PRODUCT,
                'product_slug' => '404-page',
                'blocks' => [
                    $this->block('hero', ['eyebrow' => '404', 'heading' => 'This page took a wrong turn.', 'subheading' => 'The page you are looking for does not exist or has moved.', 'cta_label' => 'Back to home', 'cta_url' => '/']),
                    $this->block('buttons', ['buttons' => [
                        ['label' => 'Browse the blog', 'url' => '/blog', 'variant' => 'outline'],
                        ['label' => 'Contact support', 'url' => '/contact', 'variant' => 'primary'],
                    ]]),
                ],
            ],
        ];
    }

    /**
     * Build a block from its registered defaults and a set of overrides.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function block(string $type, array $data = []): array
    {
        $definition = $this->blocks->get($type);

        return [
            'type' => $type,
            'schema_version' => $definition?->schemaVersion() ?? 1,
            'data' => array_replace($definition?->defaultData() ?? [], $data),
        ];
    }
}
