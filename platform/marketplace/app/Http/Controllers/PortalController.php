<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ProductAsset;
use App\Services\ReleaseDownloadAuthorizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalController extends Controller
{
    public function __construct(
        private readonly ReleaseDownloadAuthorizer $authorizer,
    ) {}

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
        $denialReason = $this->authorizer->denialReason($order, $asset, $user->getKey());

        $this->authorizer->audit($request, $order, $asset, $user->getKey(), $denialReason);

        if ($denialReason !== null) {
            return response('Download not authorized for this order.', 403);
        }

        return Storage::disk($asset->disk)->download($asset->path, $asset->filename);
    }
}
