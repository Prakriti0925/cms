<?php

namespace Database\Seeders;

use App\Content\Models\Category;
use App\Content\Models\FormSubmission;
use App\Content\Models\Media;
use App\Content\Models\Menu;
use App\Content\Models\Page;
use App\Content\Models\Post;
use App\Content\Models\Tag;
use App\Core\Audit\AuditLogger;
use App\Core\Enums\Role;
use App\Core\Models\SiteSetting;
use App\Extensions\Models\Extension;
use App\Licensing\Models\LicenseCache;
use App\Models\User;
use App\PageBuilder\Models\BlockPreset;
use App\Themes\Models\TemplateAssignment;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@cms.local'],
            [
                'name' => 'CMS Administrator',
                'password' => 'password',
                'role' => Role::Administrator,
                'email_verified_at' => now(),
            ],
        );

        $editor = User::query()->updateOrCreate(
            ['email' => 'editor@cms.local'],
            [
                'name' => 'Sarah Editor',
                'password' => 'password',
                'role' => Role::Editor,
                'email_verified_at' => now(),
            ],
        );

        $author = User::query()->updateOrCreate(
            ['email' => 'author@cms.local'],
            [
                'name' => 'Alex Author',
                'password' => 'password',
                'role' => Role::Author,
                'email_verified_at' => now(),
            ],
        );

        // Categories
        $categories = collect([
            ['name' => 'Product Updates', 'slug' => 'product-updates', 'description' => 'Release notes and new CMS features.'],
            ['name' => 'Engineering', 'slug' => 'engineering', 'description' => 'Architecture deep dives and best practices.'],
            ['name' => 'Design', 'slug' => 'design', 'description' => 'Themes, tokens, and accessible layouts.'],
            ['name' => 'Tutorials', 'slug' => 'tutorials', 'description' => 'Step-by-step guides for site builders.'],
        ])->mapWithKeys(fn (array $data): array => [
            $data['slug'] => Category::query()->updateOrCreate(['slug' => $data['slug']], $data),
        ]);

        // Tags
        $tags = collect(['Laravel', 'Filament', 'Themes', 'Blocks', 'Security', 'Performance'])
            ->mapWithKeys(fn (string $name): array => [
                strtolower($name) => Tag::query()->updateOrCreate(
                    ['slug' => strtolower($name)],
                    ['name' => $name],
                ),
            ]);

        // Media
        $heroMedia = Media::query()->updateOrCreate(
            ['path' => 'media/hero-banner.jpg'],
            [
                'disk' => 'public',
                'filename' => 'hero-banner.jpg',
                'mime_type' => 'image/jpeg',
                'size_bytes' => 245120,
                'checksum_sha256' => hash('sha256', 'hero-banner.jpg'),
                'alt_text' => 'Modern workspace hero banner',
                'uploaded_by' => $admin->id,
            ],
        );

        Media::query()->updateOrCreate(
            ['path' => 'media/agency-showcase.png'],
            [
                'disk' => 'public',
                'filename' => 'agency-showcase.png',
                'mime_type' => 'image/png',
                'size_bytes' => 182400,
                'checksum_sha256' => hash('sha256', 'agency-showcase.png'),
                'alt_text' => 'Agency portfolio showcase',
                'uploaded_by' => $editor->id,
            ],
        );

        Media::query()->updateOrCreate(
            ['path' => 'media/brand-guide.pdf'],
            [
                'disk' => 'public',
                'filename' => 'brand-guide.pdf',
                'mime_type' => 'application/pdf',
                'size_bytes' => 512000,
                'checksum_sha256' => hash('sha256', 'brand-guide.pdf'),
                'alt_text' => 'Brand guidelines PDF',
                'uploaded_by' => $admin->id,
            ],
        );

        // Pages + Revisions
        $homePage = Page::query()->updateOrCreate(
            ['slug' => 'home'],
            [
                'title' => 'Home',
                'status' => Page::STATUS_PUBLISHED,
                'published_at' => now()->subDays(5),
                'author_id' => $admin->id,
                'schema_version' => 1,
                'meta_title' => 'Welcome — Modular Laravel CMS',
                'meta_description' => 'Fast, self-hosted Laravel + Filament CMS with modular page builder blocks.',
                'document' => [
                    'schema_version' => 1,
                    'blocks' => [
                        [
                            'type' => 'hero',
                            'schema_version' => 1,
                            'data' => [
                                'eyebrow' => 'Self-Hosted Laravel CMS',
                                'heading' => 'Build Modular Sites Without Lock-In',
                                'subheading' => 'Semantic themes, versioned page builder blocks, and strict security boundaries out of the box.',
                                'cta_label' => 'Explore About Page',
                                'cta_url' => '/about',
                            ],
                        ],
                        [
                            'type' => 'text',
                            'schema_version' => 1,
                            'data' => [
                                'heading' => 'Designed for Speed & Reliability',
                                'body' => 'Every page is stored as a schema-versioned document with atomic revisions, scheduled publishing, and graceful missing-block fallbacks.',
                            ],
                        ],
                        [
                            'type' => 'cta',
                            'schema_version' => 1,
                            'data' => [
                                'heading' => 'Ready to customize your site?',
                                'description' => 'Open the Filament Admin panel to edit pages, manage menus, or preview themes in Design Studio.',
                                'button_label' => 'Open Admin Panel',
                                'button_url' => '/admin',
                            ],
                        ],
                    ],
                ],
            ],
        );
        if ($homePage->revisions()->count() === 0) {
            $homePage->createRevision($admin, 'Initial seeded home page');
        }

        $aboutPage = Page::query()->updateOrCreate(
            ['slug' => 'about'],
            [
                'title' => 'About Us',
                'status' => Page::STATUS_PUBLISHED,
                'published_at' => now()->subDays(3),
                'author_id' => $editor->id,
                'schema_version' => 1,
                'meta_title' => 'About Us',
                'meta_description' => 'Learn how our modular CMS architecture works.',
                'document' => [
                    'schema_version' => 1,
                    'blocks' => [
                        [
                            'type' => 'hero',
                            'schema_version' => 1,
                            'data' => [
                                'eyebrow' => 'Our Story',
                                'heading' => 'Built for Agencies & Product Teams',
                                'subheading' => 'Clean Laravel codebases with zero bloat and full data ownership.',
                            ],
                        ],
                        [
                            'type' => 'text',
                            'schema_version' => 1,
                            'data' => [
                                'heading' => 'Why Self-Hosted?',
                                'body' => 'Your database stays completely separate from any marketplace, and your public site stays online even if external services are unreachable.',
                            ],
                        ],
                    ],
                ],
            ],
        );
        if ($aboutPage->revisions()->count() === 0) {
            $aboutPage->createRevision($editor, 'Initial about page');
        }

        Page::query()->updateOrCreate(
            ['slug' => 'pricing'],
            [
                'title' => 'Pricing',
                'status' => Page::STATUS_PUBLISHED,
                'published_at' => now()->subDays(2),
                'author_id' => $admin->id,
                'schema_version' => 1,
                'document' => [
                    'schema_version' => 1,
                    'blocks' => [
                        [
                            'type' => 'hero',
                            'schema_version' => 1,
                            'data' => [
                                'eyebrow' => 'Transparent Pricing',
                                'heading' => 'Free Core, Optional First-Party Extensions',
                                'subheading' => 'Start with the open-source core and add themes or block packs whenever you need them.',
                            ],
                        ],
                        [
                            'type' => 'cta',
                            'schema_version' => 1,
                            'data' => [
                                'heading' => 'Browse Official Extensions',
                                'description' => 'Check out Apex Agency Theme and Pro Blocks Pack in the Marketplace.',
                                'button_label' => 'Open Marketplace',
                                'button_url' => '/admin/marketplace-browser',
                            ],
                        ],
                    ],
                ],
            ],
        );

        Page::query()->updateOrCreate(
            ['slug' => 'upcoming-launch'],
            [
                'title' => 'Upcoming Q2 Launch',
                'status' => Page::STATUS_SCHEDULED,
                'published_at' => now()->addDays(3),
                'author_id' => $editor->id,
                'schema_version' => 1,
                'document' => ['schema_version' => 1, 'blocks' => []],
            ],
        );

        Page::query()->updateOrCreate(
            ['slug' => 'internal-draft'],
            [
                'title' => 'Internal Draft Notes',
                'status' => Page::STATUS_DRAFT,
                'author_id' => $author->id,
                'schema_version' => 1,
                'document' => ['schema_version' => 1, 'blocks' => []],
            ],
        );

        // Posts
        $postsData = [
            [
                'title' => 'Introducing Our Modular Laravel 13 CMS',
                'slug' => 'introducing-modular-laravel-cms',
                'category' => 'product-updates',
                'tags' => ['laravel', 'filament'],
                'status' => Post::STATUS_PUBLISHED,
                'published_at' => now()->subDays(4),
                'author_id' => $admin->id,
                'excerpt' => 'A look at the core architecture, RBAC policies, and versioned page builder.',
                'body' => '<p>Welcome to our new self-hosted CMS built on Laravel 13 and Filament 5.</p>',
            ],
            [
                'title' => 'Designing Token-Driven Accessible Themes',
                'slug' => 'designing-token-driven-accessible-themes',
                'category' => 'design',
                'tags' => ['themes', 'performance'],
                'status' => Post::STATUS_PUBLISHED,
                'published_at' => now()->subDays(2),
                'author_id' => $editor->id,
                'excerpt' => 'How CSS custom properties and semantic landmarks keep themes fast and accessible.',
                'body' => '<p>Using <code>--cms-*</code> CSS custom properties lets site owners customize colors and typography safely.</p>',
            ],
            [
                'title' => 'Securing Extensions with Ed25519 & Staged Rollbacks',
                'slug' => 'securing-extensions-ed25519-rollbacks',
                'category' => 'engineering',
                'tags' => ['security', 'laravel'],
                'status' => Post::STATUS_PUBLISHED,
                'published_at' => now()->subDay(),
                'author_id' => $admin->id,
                'excerpt' => 'Why we verify SHA-256 + Ed25519 signatures before staging any package.',
                'body' => '<p>Every official extension is verified cryptographically and installed via a two-phase staged pipeline.</p>',
            ],
            [
                'title' => 'Building Custom Page Builder Blocks',
                'slug' => 'building-custom-page-builder-blocks',
                'category' => 'tutorials',
                'tags' => ['blocks', 'laravel'],
                'status' => Post::STATUS_PUBLISHED,
                'published_at' => now()->subHours(6),
                'author_id' => $author->id,
                'excerpt' => 'Step-by-step guide to extending BlockDefinition with schema migrations.',
                'body' => '<p>Implement <code>BlockDefinition</code> and register your block in <code>BlockRegistry</code>.</p>',
            ],
            [
                'title' => 'Scheduled Release: Summer Theme Refresh',
                'slug' => 'scheduled-summer-theme-refresh',
                'category' => 'product-updates',
                'tags' => ['themes'],
                'status' => Post::STATUS_SCHEDULED,
                'published_at' => now()->addDays(5),
                'author_id' => $editor->id,
                'excerpt' => 'Scheduled announcement for our upcoming theme tokens update.',
                'body' => '<p>Coming soon!</p>',
            ],
            [
                'title' => 'Draft: Performance Benchmarks',
                'slug' => 'draft-performance-benchmarks',
                'category' => 'engineering',
                'tags' => ['performance'],
                'status' => Post::STATUS_DRAFT,
                'published_at' => null,
                'author_id' => $author->id,
                'excerpt' => 'Work-in-progress benchmark numbers.',
                'body' => '<p>Draft notes...</p>',
            ],
        ];

        foreach ($postsData as $item) {
            $post = Post::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'body' => $item['body'],
                    'status' => $item['status'],
                    'published_at' => $item['published_at'],
                    'author_id' => $item['author_id'],
                    'category_id' => $categories[$item['category']]->id,
                    'featured_media_id' => $heroMedia->id,
                ],
            );

            $tagIds = collect($item['tags'])->map(fn (string $slug) => $tags[$slug]->id)->all();
            $post->tags()->sync($tagIds);
        }

        // Menus
        Menu::query()->updateOrCreate(
            ['slug' => 'primary-navigation'],
            [
                'name' => 'Primary Navigation',
                'location' => 'primary',
                'items' => [
                    ['label' => 'Home', 'url' => '/'],
                    ['label' => 'About', 'url' => '/about'],
                    ['label' => 'Pricing', 'url' => '/pricing'],
                    ['label' => 'Admin', 'url' => '/admin'],
                ],
            ],
        );

        Menu::query()->updateOrCreate(
            ['slug' => 'footer-links'],
            [
                'name' => 'Footer Links',
                'location' => 'footer',
                'items' => [
                    ['label' => 'About Us', 'url' => '/about'],
                    ['label' => 'Pricing', 'url' => '/pricing'],
                ],
            ],
        );

        // Site Settings
        SiteSetting::setValue('site.name', 'Modular Laravel CMS');
        SiteSetting::setValue('seo.default_title', 'Modular Laravel CMS');
        SiteSetting::setValue('seo.default_description', 'Self-hosted Laravel + Filament CMS.');
        SiteSetting::setValue('theme.tokens', [
            '--cms-color-primary' => '#1d4ed8',
            '--cms-font-sans' => 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
        ]);

        // Installed Extensions & Cached Licenses
        Extension::query()->updateOrCreate(
            ['slug' => 'apex-agency-theme'],
            [
                'name' => 'Apex Agency Theme',
                'type' => 'theme',
                'version' => '1.0.0',
                'status' => 'active',
                'manifest' => ['slug' => 'apex-agency-theme', 'version' => '1.0.0', 'type' => 'theme'],
                'installed_by' => $admin->id,
                'installed_at' => now()->subDays(2),
            ],
        );

        LicenseCache::query()->updateOrCreate(
            ['product_slug' => 'apex-agency-theme'],
            [
                'license_key_fingerprint' => hash('sha256', 'KEY-APEX-DEMO-1001'),
                'ownership_status' => 'owned',
                'update_entitlement_status' => 'active',
                'update_expires_at' => now()->addYear(),
                'activation_status' => 'active',
                'verified_at' => now(),
                'grace_until' => now()->addDays(21),
            ],
        );

        // Local/demo only: never seed a usable Pro entitlement into a production install.
        if (app()->environment(['local', 'testing'])) {
            $proDemoKey = 'KEY-PRO-DEMO-1001';

            LicenseCache::query()->updateOrCreate(
                ['product_slug' => 'pro-blocks-pack'],
                [
                    'license_key' => $proDemoKey,
                    'license_key_fingerprint' => hash('sha256', $proDemoKey),
                    'ownership_status' => 'owned',
                    'update_entitlement_status' => 'active',
                    'update_expires_at' => now()->addYear(),
                    'activation_status' => 'active',
                    'verified_at' => now(),
                    'grace_until' => now()->addDays(21),
                ],
            );
        }

        // Block Presets
        BlockPreset::query()->updateOrCreate(
            ['slug' => 'global-newsletter-cta'],
            [
                'name' => 'Global Newsletter CTA',
                'block_type' => 'cta',
                'schema_version' => 1,
                'sync_mode' => BlockPreset::SYNC_LINKED,
                'created_by' => $admin->id,
                'data' => [
                    'heading' => 'Stay in the loop with {{ site.name }}',
                    'description' => 'Get monthly release notes and theme tips.',
                    'button_label' => 'Subscribe Now',
                    'button_url' => '/pricing',
                ],
            ],
        );

        BlockPreset::query()->updateOrCreate(
            ['slug' => 'agency-hero-starter'],
            [
                'name' => 'Agency Hero Starter',
                'block_type' => 'hero',
                'schema_version' => 1,
                'sync_mode' => BlockPreset::SYNC_DETACHED,
                'created_by' => $editor->id,
                'data' => [
                    'eyebrow' => 'Digital Studio',
                    'heading' => 'We Design & Ship Modular Web Products',
                    'subheading' => 'Fast, accessible Laravel sites built for growth.',
                    'cta_label' => 'See Pricing',
                    'cta_url' => '/pricing',
                ],
            ],
        );

        // Template Assignments
        TemplateAssignment::query()->updateOrCreate(
            ['name' => 'Global Launch Announcement Bar'],
            [
                'location' => 'announcement_bar',
                'scope' => 'global',
                'priority' => 10,
                'is_active' => true,
                'document' => [
                    'schema_version' => 1,
                    'blocks' => [
                        [
                            'type' => 'text',
                            'schema_version' => 1,
                            'data' => [
                                'heading' => '',
                                'body' => '<p><strong>New:</strong> Visual Page Builder &amp; Apex Agency Theme v1.0 are now live.</p>',
                            ],
                        ],
                    ],
                ],
            ],
        );

        TemplateAssignment::query()->updateOrCreate(
            ['name' => 'Pricing Page Custom Footer CTA'],
            [
                'location' => 'footer',
                'scope' => 'page',
                'slug_pattern' => 'pricing',
                'priority' => 5,
                'is_active' => false,
                'document' => [
                    'schema_version' => 1,
                    'blocks' => [
                        [
                            'type' => 'cta',
                            'schema_version' => 1,
                            'data' => [
                                'heading' => 'Need an Enterprise Plan?',
                                'button_label' => 'Contact Sales',
                                'button_url' => '/about',
                            ],
                        ],
                    ],
                ],
            ],
        );

        // Form Submissions
        if (FormSubmission::query()->count() === 0) {
            FormSubmission::query()->create([
                'form_key' => 'contact',
                'page_id' => $homePage->id,
                'payload' => [
                    'name' => 'Alice Chen',
                    'email' => 'alice@agency.test',
                    'message' => 'We would love to use this CMS for our next 3 client launches!',
                ],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'SeededBrowser/1.0',
            ]);

            FormSubmission::query()->create([
                'form_key' => 'sales',
                'page_id' => $aboutPage->id,
                'payload' => [
                    'name' => 'Bob Rivera',
                    'email' => 'bob@studio.test',
                    'message' => 'Can we get a multi-site agency license for Apex Agency Theme?',
                ],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'SeededBrowser/1.0',
            ]);
        }

        app(AuditLogger::class)->record('system.seeded', null, ['seeder' => self::class], $admin);
    }
}
