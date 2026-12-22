<?php

use App\Http\Controllers\DraftPreviewController;
use App\Http\Controllers\FormSubmissionController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PreviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');

// Public form submission endpoint with CSRF + rate limiting.
Route::post('/forms/{formKey}/submit', [FormSubmissionController::class, 'submit'])
    ->middleware('throttle:10,1')
    ->where('formKey', '[a-z0-9_-]+')
    ->name('forms.submit');

// Temporary signed draft preview route (distinct from DesignStudio).
Route::get('/preview/pages/{page}', [DraftPreviewController::class, 'show'])
    ->middleware('signed')
    ->name('pages.draft-preview');

// Stateless separate-origin preview endpoint (no session or admin cookies).
Route::get('/preview/render', [PreviewController::class, 'render'])
    ->withoutMiddleware(['web'])
    ->name('preview.render');

Route::get('/{slug}', [PageController::class, 'show'])
    ->where('slug', '^(?!admin(?:/|$)|livewire(?:/|$)|preview(?:/|$)|forms(?:/|$)|up$)[a-z0-9-]+$')
    ->name('pages.show');
