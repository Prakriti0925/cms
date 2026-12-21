<?php

use App\Http\Controllers\PageController;
use App\Http\Controllers\PreviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');

// Stateless separate-origin preview endpoint (no session or admin cookies).
Route::get('/preview/render', [PreviewController::class, 'render'])
    ->withoutMiddleware(['web'])
    ->name('preview.render');

Route::get('/{slug}', [PageController::class, 'show'])
    ->where('slug', '^(?!admin(?:/|$)|livewire(?:/|$)|preview(?:/|$)|up$)[a-z0-9-]+$')
    ->name('pages.show');
