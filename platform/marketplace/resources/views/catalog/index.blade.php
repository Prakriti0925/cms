<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>CMS Marketplace</title>
</head>
<body>
    <header>
        <h1>CMS Marketplace</h1>
        <nav>
            <a href="{{ route('catalog.index') }}">Catalog</a>
            <a href="{{ route('portal.index') }}">Customer Portal</a>
            <a href="{{ url('/admin') }}">Admin</a>
        </nav>
    </header>
    <main>
        @forelse ($products as $product)
            <article>
                <h2><a href="{{ route('catalog.show', $product->slug) }}">{{ $product->name }}</a></h2>
                <p>{{ $product->summary }}</p>
                <p>{{ strtoupper($product->currency) }} {{ number_format($product->price_cents / 100, 2) }}</p>
            </article>
        @empty
            <p>No published extensions yet.</p>
        @endforelse
    </main>
</body>
</html>
