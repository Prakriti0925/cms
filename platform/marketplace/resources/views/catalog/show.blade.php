@extends('layouts.storefront')

@section('title', $product->name.' — CMS Marketplace')

@section('content')
    @php
        $latestVersion = $product->versions->first();
        $isFree = (int) $product->price_cents === 0;
        $typeLabel = \Illuminate\Support\Str::headline((string) $product->type);
        $compatibility = is_array($product->compatibility_matrix) ? $product->compatibility_matrix : [];
    @endphp

    <section class="detail-hero">
        <div class="container">
            <nav class="crumbs" aria-label="Breadcrumb">
                <a href="{{ route('catalog.index') }}">Marketplace</a>
                <span>/</span>
                <a href="{{ route('catalog.index') }}#products">{{ $product->category?->name ?? 'Products' }}</a>
                <span>/</span>
                <span>{{ $product->name }}</span>
            </nav>

            <div class="detail-grid">
                <div>
                    <div class="product-top">
                        <span class="pill">{{ $product->category?->name ?? 'Uncategorised' }}</span>
                        <span class="pill type">{{ $typeLabel }}</span>
                    </div>

                    <h1 class="detail-title">{{ $product->name }}</h1>
                    <p class="detail-summary">{{ $product->summary }}</p>

                    <div class="detail-preview" style="margin-top: 28px;">
                        @include('catalog.partials.preview', ['product' => $product])
                    </div>

                    <div class="detail-panel">
                        <h2>About this product</h2>
                        <p>{!! nl2br(e($product->description)) !!}</p>
                    </div>

                    <div class="detail-panel">
                        <h2>What you get</h2>
                        <ul class="feature-list">
                            <li>
                                <span class="check">✓</span>
                                <span>Production-ready {{ strtolower($typeLabel) }} built for the CMS Page Builder.</span>
                            </li>
                            <li>
                                <span class="check">✓</span>
                                <span>
                                    @if ($latestVersion)
                                        Latest release v{{ $latestVersion->version }}, ready to install.
                                    @else
                                        A published product ready for installation.
                                    @endif
                                </span>
                            </li>
                            <li>
                                <span class="check">✓</span>
                                <span>Secure licence management, product updates and release history in one place.</span>
                            </li>
                            <li>
                                <span class="check">✓</span>
                                <span>One-time purchase with clearly documented compatibility and changelog notes.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="history">
                        <h2>Version history &amp; changelogs</h2>
                        @forelse ($product->versions as $version)
                            <div class="release">
                                <div class="release-version">
                                    v{{ $version->version }}
                                    @if ($version->released_at)
                                        <span class="release-date">{{ $version->released_at->format('M j, Y') }}</span>
                                    @endif
                                </div>
                                <p>{{ $version->changelog }}</p>
                            </div>
                        @empty
                            <p class="release">No releases have been published yet.</p>
                        @endforelse
                    </div>
                </div>

                <aside class="purchase-card">
                    <span class="kicker">One-time purchase</span>
                    <div class="purchase-price">
                        @if ($isFree)
                            Free
                        @else
                            {{ strtoupper($product->currency) }} {{ number_format($product->price_cents / 100, 2) }}
                        @endif
                    </div>
                    <p class="purchase-note">
                        {{ $product->name }} is delivered as a licensed digital product for the CMS marketplace.
                    </p>

                    <div class="meta">
                        <div class="meta-row">
                            <span>Product type</span>
                            <strong>{{ $typeLabel }}</strong>
                        </div>
                        <div class="meta-row">
                            <span>Category</span>
                            <strong>{{ $product->category?->name ?? 'Uncategorised' }}</strong>
                        </div>
                        @if ($latestVersion)
                            <div class="meta-row">
                                <span>Current version</span>
                                <strong>v{{ $latestVersion->version }}</strong>
                            </div>
                        @endif
                        <div class="meta-row">
                            <span>Licence portal</span>
                            <strong>Managed by Marketplace</strong>
                        </div>
                    </div>

                    @if (! empty($compatibility))
                        <div class="meta">
                            <div class="meta-row" style="display: block;">
                                <span style="display: block; margin-bottom: 8px;">Compatibility</span>
                            </div>
                            @foreach ($compatibility as $key => $value)
                                <div class="meta-row">
                                    <span>{{ \Illuminate\Support\Str::headline((string) $key) }}</span>
                                    <strong>
                                        @if (is_array($value))
                                            {{ implode(', ', $value) }}
                                        @else
                                            {{ $value }}
                                        @endif
                                    </strong>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="meta">
                        <a class="card-cta" href="{{ route('catalog.index') }}#products">← Back to all products</a>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
