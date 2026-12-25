<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductAsset;
use App\Services\EntitlementTokenSigner;
use App\Services\ReleaseDownloadAuthorizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MarketplaceApiController extends Controller
{
    public function __construct(
        private readonly EntitlementTokenSigner $signer,
        private readonly ReleaseDownloadAuthorizer $authorizer,
    ) {}

    public function catalog(): JsonResponse
    {
        $products = Product::query()
            ->with(['category', 'versions'])
            ->where('status', 'published')
            ->get()
            ->map(fn (Product $product): array => [
                'name' => $product->name,
                'slug' => $product->slug,
                'type' => $product->type,
                'summary' => $product->summary,
                'category' => $product->category?->name,
                'price_cents' => $product->price_cents,
                'currency' => $product->currency,
                'product_url' => route('catalog.show', $product->slug),
                'checkout_url' => route('checkout.show', $product->slug),
                'compatibility_matrix' => $product->compatibility_matrix ?? [],
                'latest_version' => $product->versions->first()?->version,
                'preview_supported' => true,
            ]);

        return response()->json(['data' => $products]);
    }

    public function product(string $slug): JsonResponse
    {
        $product = Product::query()
            ->with(['category', 'versions'])
            ->where('status', 'published')
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json([
            'data' => [
                'name' => $product->name,
                'slug' => $product->slug,
                'type' => $product->type,
                'summary' => $product->summary,
                'description' => $product->description,
                'price_cents' => $product->price_cents,
                'currency' => $product->currency,
                'compatibility_matrix' => $product->compatibility_matrix ?? [],
                'versions' => $product->versions->map(fn ($v): array => [
                    'version' => $v->version,
                    'changelog' => $v->changelog,
                    'compatibility' => $v->compatibility ?? [],
                    'released_at' => $v->released_at?->toIso8601String(),
                ]),
            ],
        ]);
    }

    public function activate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'license_key' => ['required', 'string'],
            'domain' => ['required', 'string', 'max:255'],
            'instance_uuid' => ['required', 'string', 'max:128'],
        ]);

        $license = License::query()
            ->with('product')
            ->where('license_key', $validated['license_key'])
            ->first();

        if ($license === null) {
            return response()->json(['error' => 'Invalid license key.'], 404);
        }

        if ($license->ownership_status !== License::OWNERSHIP_OWNED) {
            return response()->json([
                'error' => "License cannot be activated while ownership_status is {$license->ownership_status}.",
                'ownership_status' => $license->ownership_status,
            ], 403);
        }

        $existing = $license->activations()
            ->where('domain', $validated['domain'])
            ->where('instance_uuid', $validated['instance_uuid'])
            ->first();

        $activeCount = $license->activations()->where('status', 'active')->count();

        if (($existing === null || $existing->status !== 'active') && $activeCount >= $license->seat_limit) {
            return response()->json([
                'error' => 'License seat limit reached.',
                'seat_limit' => $license->seat_limit,
            ], 422);
        }

        $activation = LicenseActivation::query()->updateOrCreate(
            [
                'license_id' => $license->getKey(),
                'domain' => $validated['domain'],
                'instance_uuid' => $validated['instance_uuid'],
            ],
            [
                'status' => 'active',
                'activated_at' => now(),
                'deactivated_at' => null,
                'last_verified_at' => now(),
            ],
        );

        $signed = $this->signer->sign($license, $activation);

        return response()->json([
            'entitlement' => $signed['payload'],
            'signature' => $signed['signature'],
            'grace_until' => now()->addDays($license->grace_days)->toIso8601String(),
        ]);
    }

    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'license_key' => ['required', 'string'],
            'domain' => ['required', 'string', 'max:255'],
            'instance_uuid' => ['required', 'string', 'max:128'],
        ]);

        $license = License::query()
            ->with('product')
            ->where('license_key', $validated['license_key'])
            ->first();

        if ($license === null) {
            return response()->json(['error' => 'Invalid license key.'], 404);
        }

        $activation = $license->activations()
            ->where('domain', $validated['domain'])
            ->where('instance_uuid', $validated['instance_uuid'])
            ->first();

        if ($activation === null) {
            return response()->json(['error' => 'Activation not found for this instance.'], 404);
        }

        $activation->update(['last_verified_at' => now()]);
        $signed = $this->signer->sign($license, $activation);

        return response()->json([
            'entitlement' => $signed['payload'],
            'signature' => $signed['signature'],
            'grace_until' => now()->addDays($license->grace_days)->toIso8601String(),
        ]);
    }

    public function deactivate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'license_key' => ['required', 'string'],
            'domain' => ['required', 'string', 'max:255'],
            'instance_uuid' => ['required', 'string', 'max:128'],
        ]);

        $license = License::query()
            ->where('license_key', $validated['license_key'])
            ->first();

        if ($license === null) {
            return response()->json(['error' => 'Invalid license key.'], 404);
        }

        $activation = $license->activations()
            ->where('domain', $validated['domain'])
            ->where('instance_uuid', $validated['instance_uuid'])
            ->firstOrFail();

        $activation->update([
            'status' => 'deactivated',
            'deactivated_at' => now(),
        ]);

        return response()->json([
            'status' => 'deactivated',
            'domain' => $activation->domain,
            'instance_uuid' => $activation->instance_uuid,
        ]);
    }

    public function latestRelease(Request $request, string $slug): JsonResponse
    {
        $licenseKey = (string) ($request->bearerToken() ?: $request->header('X-License-Key', ''));

        $product = Product::query()
            ->with('versions.assets')
            ->where('slug', $slug)
            ->firstOrFail();

        $license = License::query()
            ->where('license_key', $licenseKey)
            ->where('product_id', $product->getKey())
            ->first();

        if ($license === null || $license->ownership_status !== License::OWNERSHIP_OWNED) {
            return response()->json(['error' => 'License is not owned or is revoked/refunded.'], 403);
        }

        if (! $license->hasActiveUpdateEntitlement()) {
            return response()->json(['error' => 'Update entitlement has expired. Renewal required for new versions.'], 403);
        }

        $latestVersion = $product->versions->firstWhere('is_active', true);
        $asset = $latestVersion?->assets->first();

        if ($latestVersion === null || $asset === null) {
            return response()->json(['error' => 'No downloadable release available.'], 404);
        }

        $downloadUrl = URL::temporarySignedRoute(
            'api.releases.download',
            now()->addMinutes(max(1, (int) config('marketplace.download_ttl', 15))),
            ['order' => $license->order_id, 'asset' => $asset->getKey()],
        );

        return response()->json([
            'slug' => $product->slug,
            'version' => $latestVersion->version,
            'sha256' => $asset->sha256_checksum,
            'ed25519_sig' => $asset->ed25519_sig,
            'kid' => $asset->signing_kid,
            'min_cms_version' => $asset->min_cms_version ?? '1.0.0',
            'download_url' => $downloadUrl,
        ]);
    }

    public function downloadRelease(Request $request, Order $order, ProductAsset $asset): StreamedResponse|Response
    {
        $denialReason = $this->authorizer->denialReason($order, $asset);
        $auditUserId = $order->user_id !== null ? (int) $order->user_id : null;

        $this->authorizer->audit($request, $order, $asset, $auditUserId, $denialReason);

        if ($denialReason !== null) {
            return response('Download not authorized for this order.', 403);
        }

        return Storage::disk($asset->disk)->download($asset->path, $asset->filename);
    }
}
