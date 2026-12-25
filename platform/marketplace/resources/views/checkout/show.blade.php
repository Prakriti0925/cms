@extends('layouts.storefront')

@section('content')
    <div class="mx-auto max-w-2xl py-10">
        <h1 class="text-2xl font-bold">Checkout: {{ $product->name }}</h1>
        <p class="mt-2 text-slate-600">{{ $product->summary }}</p>

        <div class="mt-6 rounded-lg border p-6">
            <div class="flex items-center justify-between">
                <span class="font-medium">{{ $product->name }}</span>
                <span class="text-lg font-semibold">
                    @if ($product->price_cents === 0)
                        Free
                    @else
                        {{ strtoupper($product->currency) }} {{ number_format($product->price_cents / 100, 2) }}
                    @endif
                </span>
            </div>

            <form method="POST" action="{{ route('checkout.store', $product->slug) }}" class="mt-6">
                @csrf
                @if (! empty($returnUrl))
                    <input type="hidden" name="return_url" value="{{ $returnUrl }}">
                @endif
                <button type="submit" class="rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
                    Continue to Payment
                </button>
            </form>
        </div>
    </div>
@endsection
