<?php

use App\Http\Controllers\Admin\BuilderCanvasController;
use App\Http\Controllers\DraftPreviewController;
use App\Http\Controllers\FormSubmissionController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PreviewController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');

// Public form submission endpoint with CSRF + rate limiting.
Route::post('/forms/{formKey}/submit', [FormSubmissionController::class, 'submit'])
    ->middleware('throttle:10,1')
    ->where('formKey', '[a-z0-9_-]+')
    ->name('forms.submit');

// Authenticated same-origin Visual Builder canvas iframe routes.
Route::middleware(['web', \Filament\Http\Middleware\Authenticate::class])->group(function (): void {
    Route::get('/admin/pages/builder/canvas-blank', [BuilderCanvasController::class, 'blank'])
        ->name('builder.canvas.blank');
    Route::get('/admin/pages/{page}/builder/canvas', [BuilderCanvasController::class, 'show'])
        ->name('builder.canvas');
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
