<?php

namespace App\Http\Controllers;

use App\Models\DownloadAuditLog;
use App\Models\Order;
use App\Models\ProductAsset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::query()
            ->with(['items.product', 'items.version.assets', 'payments', 'refunds'])
            ->where('user_id', $request->user()->getKey())
            ->latest()
            ->get();

        return view('portal.index', ['orders' => $orders]);
    }

    public function download(Request $request, Order $order, ProductAsset $asset): StreamedResponse|Response
    {
        $user = $request->user();

        if ($order->user_id !== $user->getKey() || ! $order->isEntitledForDownload()) {
            DownloadAuditLog::query()->create([
                'user_id' => $user->getKey(),
                'order_id' => $order->getKey(),
                'product_version_id' => $asset->product_version_id,
                'product_asset_id' => $asset->getKey(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status' => 'denied',
                'reason' => $order->user_id !== $user->getKey() ? 'not_owner' : 'order_not_entitled',
            ]);

            return response('Download not authorized for this order.', 403);
        }

        DownloadAuditLog::query()->create([
            'user_id' => $user->getKey(),
            'order_id' => $order->getKey(),
            'product_version_id' => $asset->product_version_id,
            'product_asset_id' => $asset->getKey(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'allowed',
            'reason' => null,
        ]);

        return Storage::disk($asset->disk)->download($asset->path, $asset->filename);
    }
}
