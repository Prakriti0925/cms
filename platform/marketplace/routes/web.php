<?php

use App\Http\Controllers\Api\V1\MarketplaceApiController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\WebhookController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/products/{slug}', [CatalogController::class, 'show'])->name('catalog.show');

Route::get('/checkout/success', [CheckoutController::class, 'success'])->name('checkout.success');
Route::get('/checkout/cancel', [CheckoutController::class, 'cancel'])->name('checkout.cancel');
Route::get('/checkout/{product:slug}', [CheckoutController::class, 'show'])->name('checkout.show');

Route::middleware('auth')->group(function (): void {
    Route::post('/checkout/{product:slug}', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/portal', [PortalController::class, 'index'])->name('portal.index');
    Route::get('/portal/downloads/{order}/{asset}', [PortalController::class, 'download'])->name('portal.download');
});

Route::post('/webhooks/{provider}', [WebhookController::class, 'handle'])
    ->withoutMiddleware([PreventRequestForgery::class])
    ->name('webhooks.handle');

Route::prefix('api/v1')
    ->withoutMiddleware([PreventRequestForgery::class])
    ->middleware('throttle:60,1')
    ->group(function (): void {
        Route::get('/health', fn () => response()->json(['status' => 'ok', 'timestamp' => now()->toIso8601String()]));
        Route::get('/catalog', [MarketplaceApiController::class, 'catalog']);
        Route::get('/products/{slug}', [MarketplaceApiController::class, 'product']);

        Route::middleware('throttle:20,1')->group(function (): void {
            Route::post('/licenses/activate', [MarketplaceApiController::class, 'activate']);
            Route::post('/licenses/verify', [MarketplaceApiController::class, 'verify']);
            Route::post('/licenses/deactivate', [MarketplaceApiController::class, 'deactivate']);
            Route::get('/releases/{slug}/latest', [MarketplaceApiController::class, 'latestRelease']);
        });

        Route::get('/releases/download/{order}/{asset}', [MarketplaceApiController::class, 'downloadRelease'])
            ->middleware('signed')
            ->name('api.releases.download');
    });
