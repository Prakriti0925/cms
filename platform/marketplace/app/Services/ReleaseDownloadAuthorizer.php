<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DownloadAuditLog;
use App\Models\License;
use App\Models\Order;
use App\Models\ProductAsset;
use Illuminate\Http\Request;

final class ReleaseDownloadAuthorizer
{
    public function denialReason(Order $order, ProductAsset $asset, ?int $actingUserId = null): ?string
    {
        $asset->loadMissing('version');
        $productId = $asset->version?->product_id;

        if ($actingUserId !== null && $order->user_id !== $actingUserId) {
            return 'not_owner';
        }

        if (! $order->isEntitledForDownload()) {
            return 'order_not_entitled';
        }

        if ($productId === null || ! $order->items()->where('product_id', $productId)->exists()) {
            return 'asset_not_in_order';
        }

        if (License::query()
            ->where('order_id', $order->getKey())
            ->where('product_id', $productId)
            ->where('ownership_status', '!=', License::OWNERSHIP_OWNED)
            ->exists()) {
            return 'license_revoked';
        }

        return null;
    }

    public function audit(
        Request $request,
        Order $order,
        ProductAsset $asset,
        ?int $userId,
        ?string $denialReason,
    ): void {
        DownloadAuditLog::query()->create([
            'user_id' => $userId,
            'order_id' => $order->getKey(),
            'product_version_id' => $asset->product_version_id,
            'product_asset_id' => $asset->getKey(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => $denialReason === null ? 'allowed' : 'denied',
            'reason' => $denialReason,
        ]);
    }
}
