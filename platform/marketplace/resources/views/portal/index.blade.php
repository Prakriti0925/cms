<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Customer Portal — CMS Marketplace</title>
</head>
<body>
    <main>
        <h1>Your Orders &amp; Downloads</h1>
        @forelse ($orders as $order)
            <article data-order="{{ $order->order_number }}">
                <h2>Order {{ $order->order_number }} — {{ $order->status }}</h2>
                @if ($order->status === \App\Models\Order::STATUS_PAYMENT_FAILED)
                    <p role="alert">Payment failed: {{ $order->failure_reason }}. Please retry payment to restore access.</p>
                @endif
                @if ($order->renews_at)
                    <p>Renews: {{ $order->renews_at->toDateString() }}</p>
                @endif
                @if (! empty($order->registered_domains))
                    <p>Domains: {{ implode(', ', $order->registered_domains) }}</p>
                @endif
                @if ($order->isEntitledForDownload())
                    <ul>
                        @foreach ($order->items as $item)
                            @foreach ($item->version?->assets ?? [] as $asset)
                                <li>
                                    <a href="{{ route('portal.download', [$order, $asset]) }}">
                                        Download {{ $asset->filename }}
                                    </a>
                                </li>
                            @endforeach
                        @endforeach
                    </ul>
                @endif
            </article>
        @empty
            <p>You have no orders yet.</p>
        @endforelse
    </main>
</body>
</html>
