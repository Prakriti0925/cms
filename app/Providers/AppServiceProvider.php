<?php

namespace App\Providers;

use App\Content\Models\Category;
use App\Content\Models\FormSubmission;
use App\Content\Models\Media;
use App\Content\Models\Menu;
use App\Content\Models\Page;
use App\Content\Models\Post;
use App\Content\Models\Tag;
use App\Content\Services\MenuNormalizer;
use App\Core\Audit\AuditLogger;
use App\Core\Models\AuditLog;
use App\Core\Models\SiteSetting;
use App\Core\Policies\AuditLogPolicy;
use App\Core\Policies\BlockPresetPolicy;
use App\Core\Policies\CategoryPolicy;
use App\Core\Policies\FormSubmissionPolicy;
use App\Core\Policies\MediaPolicy;
use App\Core\Policies\MenuPolicy;
use App\Core\Policies\PagePolicy;
use App\Core\Policies\PostPolicy;
use App\Core\Policies\TagPolicy;
use App\Core\Policies\TemplateAssignmentPolicy;
use App\Core\Policies\UserPolicy;
use App\Extensions\CompatibilityChecker;
use App\Extensions\Contracts\HealthChecker;
use App\Extensions\Contracts\MigrationRunner;
use App\Extensions\DefaultHealthChecker;
use App\Extensions\HookRegistry;
use App\Extensions\NullMigrationRunner;
use App\Extensions\PackageVerifier;
use App\Extensions\StagedExtensionInstaller;
use App\Models\User;
use App\PageBuilder\BlockActionRegistry;
use App\PageBuilder\BlockMigrator;
use App\PageBuilder\BlockRegistry;
use App\PageBuilder\BrandKit;
use App\PageBuilder\Blocks\AccordionBlock;
use App\PageBuilder\Blocks\AudioBlock;
use App\PageBuilder\Blocks\BadgeBlock;
use App\PageBuilder\Blocks\BreadcrumbsBlock;
use App\PageBuilder\Blocks\ButtonBlock;
use App\PageBuilder\Blocks\ButtonsBlock;
use App\PageBuilder\Blocks\CalloutBlock;
use App\PageBuilder\Blocks\CarouselBlock;
use App\PageBuilder\Blocks\CodeBlock;
use App\PageBuilder\Blocks\ColumnsBlock;
use App\PageBuilder\Blocks\CountdownBlock;
use App\PageBuilder\Blocks\CtaBlock;
use App\PageBuilder\Blocks\DetailsBlock;
use App\PageBuilder\Blocks\DivBlock;
use App\PageBuilder\Blocks\DividerBlock;
use App\PageBuilder\Blocks\DocumentBlock;
use App\PageBuilder\Blocks\EmbedBlock;
use App\PageBuilder\Blocks\FlexboxBlock;
use App\PageBuilder\Blocks\FormBlock;
use App\PageBuilder\Blocks\GridBlock;
use App\PageBuilder\Blocks\HeadingBlock;
use App\PageBuilder\Blocks\HeroBlock;
use App\PageBuilder\Blocks\ImageBlock;
use App\PageBuilder\Blocks\ListBlock;
use App\PageBuilder\Blocks\LoopGridBlock;
use App\PageBuilder\Blocks\MapEmbedBlock;
use App\PageBuilder\Blocks\MathBlock;
use App\PageBuilder\Blocks\MetaBarBlock;
use App\PageBuilder\Blocks\PostListBlock;
use App\PageBuilder\Blocks\PreformattedBlock;
use App\PageBuilder\Blocks\PricingTableBlock;
use App\PageBuilder\Blocks\QuoteBlock;
use App\PageBuilder\Blocks\SiteTitleBlock;
use App\PageBuilder\Blocks\SocialShareBlock;
use App\PageBuilder\Blocks\SpacerBlock;
use App\PageBuilder\Blocks\StarRatingBlock;
use App\PageBuilder\Blocks\StatCounterBlock;
use App\PageBuilder\Blocks\SvgBlock;
use App\PageBuilder\Blocks\TableBlock;
use App\PageBuilder\Blocks\TableOfContentsBlock;
use App\PageBuilder\Blocks\TabsBlock;
use App\PageBuilder\Blocks\TextBlock;
use App\PageBuilder\Blocks\TextLinkBlock;
use App\PageBuilder\Blocks\VideoBlock;
use App\PageBuilder\DocumentSchema;
use App\PageBuilder\DynamicFieldResolver;
use App\PageBuilder\Models\BlockPreset;
use App\PageBuilder\PageAssetCollector;
use App\PageBuilder\PageHealthChecker;
use App\PageBuilder\PageRenderer;
use App\PageBuilder\PatternRegistry;
use App\Themes\Models\TemplateAssignment;
use App\Themes\TemplateRegionRenderer;
use App\Themes\TemplateResolver;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AuditLogger::class);
        $this->app->singleton(HookRegistry::class);
        $this->app->scoped(PageAssetCollector::class);
        $this->app->singleton(BlockRegistry::class, function (): BlockRegistry {
            $registry = new BlockRegistry;
            $registry->register(new DivBlock);
            $registry->register(new FlexboxBlock);
            $registry->register(new GridBlock);
            $registry->register(new ButtonBlock);
            $registry->register(new BadgeBlock);
            $registry->register(new TextLinkBlock);
            $registry->register(new CalloutBlock);
            $registry->register(new BreadcrumbsBlock);
            $registry->register(new TableOfContentsBlock);
            $registry->register(new MetaBarBlock);
            $registry->register(new SocialShareBlock);
            $registry->register(new CarouselBlock);
            $registry->register(new PricingTableBlock);
            $registry->register(new CountdownBlock);
            $registry->register(new StatCounterBlock);
            $registry->register(new StarRatingBlock);
            $registry->register(new MapEmbedBlock);
            $registry->register(new SvgBlock);
            $registry->register(new TabsBlock);
            $registry->register(new AccordionBlock);
            $registry->register(new HeroBlock);
            $registry->register(new HeadingBlock);
            $registry->register(new TextBlock);
            $registry->register(new ImageBlock);
            $registry->register(new AudioBlock);
            $registry->register(new VideoBlock);
            $registry->register(new DocumentBlock);
            $registry->register(new ColumnsBlock);
            $registry->register(new ListBlock);
            $registry->register(new QuoteBlock);
            $registry->register(new CodeBlock);
            $registry->register(new DetailsBlock);
            $registry->register(new MathBlock);
            $registry->register(new PreformattedBlock);
            $registry->register(new TableBlock);
            $registry->register(new ButtonsBlock);
            $registry->register(new SpacerBlock);
            $registry->register(new DividerBlock);
            $registry->register(new SiteTitleBlock);
            $registry->register(new PostListBlock);
            $registry->register(new LoopGridBlock);
            $registry->register(new EmbedBlock);
            $registry->register(new CtaBlock);
            $registry->register(new FormBlock);

            return $registry;
        });
        $this->app->singleton(PatternRegistry::class, function (): PatternRegistry {
            $patterns = new PatternRegistry;

            $patterns->register('landing_hero_cta', [
                'label' => 'Landing Hero + CTA',
                'description' => '2-block conversion section',
                'category' => 'Marketing',
                'blocks' => [
                    ['type' => 'hero', 'schema_version' => 1, 'data' => ['eyebrow' => 'Launch Ready', 'heading' => 'Build Modern Sites Faster', 'subheading' => 'Modular blocks, clean themes, zero lock-in.', 'cta_label' => 'Get Started', 'cta_url' => '/pricing']],
                    ['type' => 'cta', 'schema_version' => 1, 'data' => ['heading' => 'Ready to launch?', 'description' => 'Start with the free core today.', 'button_label' => 'Contact Us', 'button_url' => '/about']],
                ],
            ]);

            $patterns->register('about_section', [
                'label' => 'About Section',
                'description' => 'Heading + 2-column copy & quote',
                'category' => 'Editorial',
                'blocks' => [
                    ['type' => 'heading', 'schema_version' => 1, 'data' => ['level' => 'h2', 'heading' => 'About Our Team']],
                    ['type' => 'columns', 'schema_version' => 1, 'data' => [
                        'layout' => '50_50',
                        'columns' => [
                            ['blocks' => [['type' => 'text', 'schema_version' => 1, 'data' => ['body' => '<p>We build fast, accessible web software.</p>']]]],
                            ['blocks' => [['type' => 'quote', 'schema_version' => 1, 'data' => ['quote' => 'Simplicity is the ultimate sophistication.', 'citation' => 'Studio Motto']]]],
                        ],
                    ]],
                ],
            ]);

            return $patterns;
        });

        $this->app->singleton(BlockMigrator::class);
        $this->app->singleton(BlockActionRegistry::class);
        $this->app->singleton(BrandKit::class);
        $this->app->singleton(PageHealthChecker::class);
        $this->app->singleton(DocumentSchema::class);
        $this->app->singleton(DynamicFieldResolver::class);
        $this->app->singleton(TemplateResolver::class);
        $this->app->singleton(TemplateRegionRenderer::class);
        $this->app->singleton(PageRenderer::class);
        $this->app->singleton(CompatibilityChecker::class);
        $this->app->bind(MigrationRunner::class, NullMigrationRunner::class);
        $this->app->bind(HealthChecker::class, DefaultHealthChecker::class);
        $this->app->bind(StagedExtensionInstaller::class);
        $this->app->singleton(PackageVerifier::class, function (): PackageVerifier {
            $keys = config('cms.package_signing_keys', []);

            return new PackageVerifier(is_array($keys) ? $keys : []);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::addNamespace('theme', base_path('themes/default/views'));

        View::composer('theme::layouts.app', function (BladeView $view): void {
            $normalizer = app(MenuNormalizer::class);

            if (! $view->offsetExists('primaryMenu')) {
                $primaryMenu = Schema::hasTable('menus')
                    ? Menu::query()->where('location', 'primary')->latest('updated_at')->first()
                    : null;

                $view->with('primaryMenu', $primaryMenu);
            }

            if (! $view->offsetExists('primaryMenuData')) {
                $view->with('primaryMenuData', $normalizer->normalizeMenu($view->offsetGet('primaryMenu'), 'primary'));
            }

            if (! $view->offsetExists('footerMenu')) {
                $footerMenu = Schema::hasTable('menus')
                    ? Menu::query()->where('location', 'footer')->latest('updated_at')->first()
                    : null;

                $view->with('footerMenu', $footerMenu);
            }

            if (! $view->offsetExists('footerMenuData')) {
                $view->with('footerMenuData', $normalizer->normalizeMenu($view->offsetGet('footerMenu'), 'footer'));
            }

            if (! $view->offsetExists('themeTokens')) {
                $tokens = SiteSetting::getValue('theme.tokens', []);
                $view->with('themeTokens', is_array($tokens) ? $tokens : []);
            }

            if (! $view->offsetExists('templateRegions')) {
                $page = $view->offsetExists('page') ? $view->offsetGet('page') : null;
                $post = $view->offsetExists('post') ? $view->offsetGet('post') : null;

                $view->with('templateRegions', app(TemplateRegionRenderer::class)->renderRegions(
                    $page instanceof Page ? $page : null,
                    $post instanceof Post ? $post : null,
                ));
            }
        });

        Gate::policy(Page::class, PagePolicy::class);
        Gate::policy(Post::class, PostPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Tag::class, TagPolicy::class);
        Gate::policy(Media::class, MediaPolicy::class);
        Gate::policy(Menu::class, MenuPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(TemplateAssignment::class, TemplateAssignmentPolicy::class);
        Gate::policy(BlockPreset::class, BlockPresetPolicy::class);
        Gate::policy(FormSubmission::class, FormSubmissionPolicy::class);
    }
}
