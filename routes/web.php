<?php

use App\Http\Controllers\Admin\BuilderApiController;
use App\Http\Controllers\Admin\BuilderCanvasController;
use App\Http\Controllers\Admin\StudioBuilderController;
use App\Http\Controllers\Admin\StylePresetController;
use App\Http\Controllers\DraftPreviewController;
use App\Http\Controllers\FormSubmissionController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PreviewController;
use App\Http\Controllers\SearchController;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');

// Public form submission endpoint with CSRF + rate limiting.
Route::post('/forms/{formKey}/submit', [FormSubmissionController::class, 'submit'])
    ->middleware('throttle:10,1')
    ->where('formKey', '[a-z0-9_-]+')
    ->name('forms.submit');

// Authenticated same-origin Visual Builder canvas iframe & Vue API routes.
Route::middleware(['web', Authenticate::class])->group(function (): void {
    Route::get('/admin/pages/{page}/studio', [StudioBuilderController::class, 'show'])
        ->name('builder.studio');
    Route::get('/admin/pages/builder/canvas-blank', [BuilderCanvasController::class, 'blank'])
        ->name('builder.canvas.blank');
    Route::get('/admin/pages/{page}/builder/canvas', [BuilderCanvasController::class, 'show'])
        ->name('builder.canvas');

    Route::get('/admin/api/builder/blank', [BuilderApiController::class, 'blank'])
        ->name('builder.api.blank');
    Route::post('/admin/api/builder/blank/render', [BuilderApiController::class, 'renderBlank'])
        ->name('builder.api.blank.render');
    Route::get('/admin/api/builder/pages/{page}', [BuilderApiController::class, 'show'])
        ->name('builder.api.show');
    Route::post('/admin/api/builder/pages/{page}/render', [BuilderApiController::class, 'render'])
        ->name('builder.api.render');
    Route::post('/admin/api/builder/pages/{page}/render-fragment', [BuilderApiController::class, 'renderFragment'])
        ->name('builder.api.render-fragment');
    Route::post('/admin/api/builder/pages/{page}/draft', [BuilderApiController::class, 'saveDraft'])
        ->name('builder.api.draft');
    Route::post('/admin/api/builder/pages/{page}/publish', [BuilderApiController::class, 'publish'])
        ->name('builder.api.publish');
    Route::post('/admin/api/builder/pages/{page}/lock/heartbeat', [BuilderApiController::class, 'lockHeartbeat'])
        ->name('builder.api.lock-heartbeat');
    Route::post('/admin/api/builder/pages/{page}/lock/release', [BuilderApiController::class, 'releaseLock'])
        ->name('builder.api.lock-release');
    Route::post('/admin/api/builder/pages/{page}/presets', [BuilderApiController::class, 'savePreset'])
        ->name('builder.api.presets');
    Route::post('/admin/api/builder/pages/{page}/revisions/{revisionId}/restore', [BuilderApiController::class, 'restoreRevision'])
        ->name('builder.api.restore');
    Route::get('/admin/api/builder/media', [BuilderApiController::class, 'listMedia'])
        ->name('builder.api.media.index');
    Route::post('/admin/api/builder/media', [BuilderApiController::class, 'uploadMedia'])
        ->name('builder.api.media');
    Route::get('/admin/api/builder/style-presets', [StylePresetController::class, 'index'])
        ->name('builder.api.style-presets.index');
    Route::post('/admin/api/builder/style-presets', [StylePresetController::class, 'store'])
        ->name('builder.api.style-presets.store');
    Route::put('/admin/api/builder/style-presets/{stylePreset}', [StylePresetController::class, 'update'])
        ->name('builder.api.style-presets.update');
    Route::delete('/admin/api/builder/style-presets/{stylePreset}', [StylePresetController::class, 'destroy'])
        ->name('builder.api.style-presets.destroy');
    Route::get('/admin/api/builder/design-system', [BuilderApiController::class, 'getDesignSystem'])
        ->name('builder.api.design-system.show');
    Route::put('/admin/api/builder/design-system', [BuilderApiController::class, 'updateDesignSystem'])
        ->name('builder.api.design-system.update');
    Route::get('/admin/api/builder/global-classes', [BuilderApiController::class, 'listGlobalClasses'])
        ->name('builder.api.global-classes.index');
    Route::post('/admin/api/builder/global-classes', [BuilderApiController::class, 'upsertGlobalClass'])
        ->name('builder.api.global-classes.store');
    Route::delete('/admin/api/builder/global-classes/{slug}', [BuilderApiController::class, 'deleteGlobalClass'])
        ->where('slug', '[a-z0-9-]+')
        ->name('builder.api.global-classes.destroy');
    Route::get('/admin/api/builder/components', [BuilderApiController::class, 'listComponents'])
        ->name('builder.api.components.index');
    Route::put('/admin/api/builder/components/{preset}', [BuilderApiController::class, 'updateComponent'])
        ->name('builder.api.components.update');
    Route::delete('/admin/api/builder/components/{preset}', [BuilderApiController::class, 'deleteComponent'])
        ->name('builder.api.components.destroy');
});

// Temporary signed draft preview route (distinct from DesignStudio).
Route::get('/preview/pages/{page}', [DraftPreviewController::class, 'show'])
    ->middleware('signed')
    ->name('pages.draft-preview');

// Stateless separate-origin preview endpoint (no session or admin cookies).
Route::get('/preview/render', [PreviewController::class, 'render'])
    ->withoutMiddleware(['web'])
    ->name('preview.render');

// Frontend content routes (registered before catch-all /{slug}).
Route::get('/blog', [PostController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [PostController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('blog.show');
Route::get('/category/{slug}', [PostController::class, 'category'])->where('slug', '[a-z0-9-]+')->name('category.show');
Route::get('/tag/{slug}', [PostController::class, 'tag'])->where('slug', '[a-z0-9-]+')->name('tag.show');
Route::get('/search', [SearchController::class, 'index'])->name('search');

Route::get('/{slug}', [PageController::class, 'show'])
    ->where('slug', '^(?!admin(?:/|$)|livewire(?:/|$)|preview(?:/|$)|forms(?:/|$)|blog(?:/|$)|category(?:/|$)|tag(?:/|$)|search(?:/|$)|up$)[a-z0-9-]+$')
    ->name('pages.show');
