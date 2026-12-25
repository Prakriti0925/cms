<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\ReturnUrlValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    private const RETURN_URL_SESSION_KEY = 'checkout.return_url';

    public function __construct(
        private readonly PaymentGatewayInterface $gateway,
        private readonly ReturnUrlValidator $returnUrlValidator,
    ) {}

    public function show(Request $request, Product $product): View
    {
        abort_unless($product->status === 'published', 404);

        $product->load(['category', 'versions']);
        $returnUrl = $this->resolveAndStoreReturnUrl($request);

        return view('checkout.show', [
            'product' => $product,
            'returnUrl' => $returnUrl,
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->status === 'published', 404);

        $user = $request->user();
        abort_if($user === null, 401);

        $this->resolveAndStoreReturnUrl($request);

        $latestVersion = $product->versions()->latest('id')->first();

        /** @var Order $order */
        $order = DB::transaction(function () use ($user, $product, $latestVersion): Order {
            $existingPending = Order::query()
                ->where('user_id', $user->id)
                ->where('status', Order::STATUS_PENDING)
                ->whereHas('items', fn ($query) => $query->where('product_id', $product->id))
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($existingPending !== null) {
                return $existingPending;
            }

            $order = Order::query()->create([
                'order_number' => 'ORD-'.strtoupper(Str::random(10)),
                'user_id' => $user->id,
                'status' => Order::STATUS_PENDING,
                'subtotal_cents' => $product->price_cents,
                'total_cents' => $product->price_cents,
                'currency' => $product->currency,
            ]);

            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'product_version_id' => $latestVersion?->id,
                'unit_price_cents' => $product->price_cents,
                'quantity' => 1,
            ]);

            return $order;
        });

        $session = $this->gateway->createCheckoutSession(
            $order,
            route('checkout.success', ['order' => $order->order_number]),
            route('checkout.cancel', ['order' => $order->order_number]),
        );

        return redirect()->away($session['redirect_url']);
    }

    public function success(Request $request): View
    {
        $orderNumber = (string) $request->query('order', '');
        $returnUrl = $this->resolveAndStoreReturnUrl($request);
        $order = null;

        if ($orderNumber !== '' && $request->user() !== null) {
            $order = Order::query()
                ->where('order_number', $orderNumber)
                ->where('user_id', $request->user()->id)
                ->first();
        }

        return view('checkout.success', [
            'orderNumber' => $orderNumber,
            'isPaid' => $order?->status === Order::STATUS_PAID,
            'returnUrl' => $returnUrl,
        ]);
    }

    public function cancel(Request $request): View
    {
        return view('checkout.cancel', [
            'orderNumber' => (string) $request->query('order', ''),
            'returnUrl' => $this->resolveAndStoreReturnUrl($request),
        ]);
    }

    private function resolveAndStoreReturnUrl(Request $request): ?string
    {
        if ($request->has('return_url')) {
            $validated = $this->returnUrlValidator->validate((string) $request->input('return_url'));

            if ($validated !== null) {
                $request->session()->put(self::RETURN_URL_SESSION_KEY, $validated);
            } else {
                $request->session()->forget(self::RETURN_URL_SESSION_KEY);
            }

            return $validated;
        }

        $stored = $request->session()->get(self::RETURN_URL_SESSION_KEY);

        return is_string($stored) ? $this->returnUrlValidator->validate($stored) : null;
    }
}
