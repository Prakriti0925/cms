@extends('layouts.storefront')

@section('title', 'CMS Marketplace — Templates, blocks and themes')

@section('content')
    @php
        $publishedCount = $products->count();
        $lowestPrice = $products->min('price_cents');
    @endphp

    <section class="hero">
        <div class="container">
            <span class="eyebrow">CMS Marketplace</span>
            <h1>Build faster.<br>Ship something <em>remarkable.</em></h1>
            <p class="hero-copy">
                Production-ready templates, flexible blocks and dependable extensions for the CMS Page Builder.
                One licence, instant access, and updates you can trust.
            </p>
            <div class="hero-meta">
                <span class="chip"><strong>{{ $publishedCount }}</strong> products available</span>
                <span class="chip">From <strong>${{ number_format(((int) $lowestPrice) / 100, 0) }}</strong></span>
                <span class="chip">Built for the <strong>CMS Page Builder</strong></span>
            </div>
        </div>
    </section>

    <section class="section" id="products">
        <div class="container">
            <div class="section-heading">
                <div>
                    <h2>Explore the collection</h2>
                    <p>Every product is built for modern, editor-friendly publishing workflows.</p>
                </div>
                <span class="count">{{ $publishedCount }} {{ $publishedCount === 1 ? 'product' : 'products' }}</span>
            </div>

            @if ($products->isEmpty())
                <div class="empty">No published products are available yet.</div>
            @else
                <div class="product-grid">
                    @foreach ($products as $product)
                        @php
                            $latestVersion = $product->versions->first();
                            $isFree = (int) $product->price_cents === 0;
                        @endphp
                        <article class="product-card">
                            @include('catalog.partials.preview', ['product' => $product])

                            <div class="product-card-body">
                                <div class="product-top">
                                    <span class="pill">{{ $product->category?->name ?? 'Uncategorised' }}</span>
                                    <span class="pill type">{{ \Illuminate\Support\Str::headline((string) $product->type) }}</span>
                                </div>

                                <h3>{{ $product->name }}</h3>
                                <p class="product-summary">{{ $product->summary }}</p>

                                <div class="product-footer">
                                    <div>
                                        <div class="price-label">One-time price</div>
                                        <div class="price">
                                            @if ($isFree)
                                                Free
                                            @else
                                                {{ strtoupper($product->currency) }} {{ number_format($product->price_cents / 100, 2) }}
                                            @endif
                                        </div>
                                    </div>
                                    <a class="card-cta" href="{{ route('catalog.show', $product->slug) }}">
                                        View product →
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
