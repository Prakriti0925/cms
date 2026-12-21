<?php

namespace App\Providers;

use App\Content\Models\Category;
use App\Content\Models\Media;
use App\Content\Models\Menu;
use App\Content\Models\Page;
use App\Content\Models\Post;
use App\Content\Models\Tag;
use App\Core\Audit\AuditLogger;
use App\Core\Models\AuditLog;
use App\Core\Models\SiteSetting;
use App\Core\Policies\AuditLogPolicy;
use App\Core\Policies\CategoryPolicy;
use App\Core\Policies\MediaPolicy;
use App\Core\Policies\MenuPolicy;
use App\Core\Policies\PagePolicy;
use App\Core\Policies\PostPolicy;
use App\Core\Policies\TagPolicy;
use App\Core\Policies\UserPolicy;
use App\Extensions\CompatibilityChecker;
use App\Extensions\Contracts\HealthChecker;
use App\Extensions\Contracts\MigrationRunner;
use App\Extensions\DefaultHealthChecker;
use App\Extensions\NullMigrationRunner;
use App\Extensions\StagedExtensionInstaller;
use App\Models\User;
use App\PageBuilder\BlockMigrator;
use App\PageBuilder\BlockRegistry;
use App\PageBuilder\Blocks\CtaBlock;
use App\PageBuilder\Blocks\HeroBlock;
use App\PageBuilder\Blocks\TextBlock;
use App\PageBuilder\DocumentSchema;
use App\PageBuilder\PageRenderer;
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
        $this->app->singleton(BlockRegistry::class, function (): BlockRegistry {
            $registry = new BlockRegistry;
            $registry->register(new HeroBlock);
            $registry->register(new TextBlock);
            $registry->register(new CtaBlock);

            return $registry;
        });
        $this->app->singleton(BlockMigrator::class);
        $this->app->singleton(DocumentSchema::class);
        $this->app->singleton(PageRenderer::class);
        $this->app->singleton(CompatibilityChecker::class);
        $this->app->bind(MigrationRunner::class, NullMigrationRunner::class);
        $this->app->bind(HealthChecker::class, DefaultHealthChecker::class);
        $this->app->bind(StagedExtensionInstaller::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::addNamespace('theme', base_path('themes/default/views'));

        View::composer('theme::layouts.app', function (BladeView $view): void {
            if (! $view->offsetExists('primaryMenu')) {
                $primaryMenu = Schema::hasTable('menus')
                    ? Menu::query()->where('location', 'primary')->latest('updated_at')->first()
                    : null;

                $view->with('primaryMenu', $primaryMenu);
            }

            if (! $view->offsetExists('footerMenu')) {
                $footerMenu = Schema::hasTable('menus')
                    ? Menu::query()->where('location', 'footer')->latest('updated_at')->first()
                    : null;

                $view->with('footerMenu', $footerMenu);
            }

            if (! $view->offsetExists('themeTokens')) {
                $tokens = SiteSetting::getValue('theme.tokens', []);
                $view->with('themeTokens', is_array($tokens) ? $tokens : []);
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
    }
}
