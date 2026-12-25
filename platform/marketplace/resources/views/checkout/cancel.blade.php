@extends('layouts.storefront')

@section('content')
    <div class="mx-auto max-w-2xl py-10">
        <h1 class="text-2xl font-bold">Checkout Canceled</h1>
        <p class="mt-2 text-slate-600">
            Your checkout session {{ $orderNumber !== '' ? 'for '.$orderNumber : '' }} was canceled. No payment was captured.
        </p>
        <div class="mt-6 flex flex-wrap items-center gap-3">
            @if (! empty($returnUrl))
                <a href="{{ $returnUrl }}" class="inline-block rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
                    Back to CMS
                </a>
            @endif
            <a href="{{ route('catalog.index') }}" class="inline-block rounded bg-slate-800 px-4 py-2 text-sm font-medium text-white">
                Back to Catalog
            </a>
        </div>
    </div>
@endsection
