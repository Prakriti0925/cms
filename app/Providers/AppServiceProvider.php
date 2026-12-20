<?php

namespace App\Providers;

use App\Content\Models\Media;
use App\Content\Models\Menu;
use App\Content\Models\Page;
use App\Content\Models\Post;
use App\Core\Audit\AuditLogger;
use App\Core\Models\AuditLog;
use App\Core\Policies\AuditLogPolicy;
use App\Core\Policies\MediaPolicy;
use App\Core\Policies\MenuPolicy;
use App\Core\Policies\PagePolicy;
use App\Core\Policies\PostPolicy;
use App\PageBuilder\BlockMigrator;
use App\PageBuilder\BlockRegistry;
use App\PageBuilder\DocumentSchema;
use App\PageBuilder\PageRenderer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AuditLogger::class);
        $this->app->singleton(BlockRegistry::class);
        $this->app->singleton(BlockMigrator::class);
        $this->app->singleton(DocumentSchema::class);
        $this->app->singleton(PageRenderer::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::addNamespace('theme', base_path('themes/default/views'));

        Gate::policy(Page::class, PagePolicy::class);
        Gate::policy(Post::class, PostPolicy::class);
        Gate::policy(Media::class, MediaPolicy::class);
        Gate::policy(Menu::class, MenuPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
    }
}
