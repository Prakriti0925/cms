@extends('layouts.storefront')

@section('content')
    <div class="mx-auto max-w-2xl py-10">
        @if (! empty($isPaid))
            <h1 class="text-2xl font-bold">Payment Confirmed</h1>
            <p class="mt-2 text-slate-600">
                Your order {{ $orderNumber !== '' ? $orderNumber : '' }} is paid and your license has been issued.
            </p>
            <div class="mt-6 flex flex-wrap items-center gap-3">
                @if (! empty($returnUrl))
                    <a
                        href="{{ $returnUrl }}"
                        class="inline-block rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500"
                    >
                        Return to CMS &amp; Install
                    </a>
                @endif
                <a href="{{ route('portal.index') }}" class="inline-block rounded border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">
                    Go to Customer Portal
                </a>
            </div>
        @else
            <h1 class="text-2xl font-bold">Order Received</h1>
            <p class="mt-2 text-slate-600">
                Confirming your payment... Your order {{ $orderNumber !== '' ? $orderNumber : '' }} is pending payment confirmation.
                Your license will be issued automatically once the payment webhook is verified.
            </p>
            <div class="mt-6 flex flex-wrap items-center gap-3">
                <a
                    href="{{ request()->fullUrl() }}"
                    class="inline-block rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500"
                >
                    Refresh Status
                </a>
                @if (! empty($returnUrl))
                    <a
                        href="{{ $returnUrl }}"
                        class="inline-block rounded border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700"
                    >
                        Return to CMS &amp; Install
                    </a>
                @endif
                <a href="{{ route('portal.index') }}" class="inline-block rounded border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">
                    Go to Customer Portal
                </a>
            </div>
        @endif
    </div>
@endsection
