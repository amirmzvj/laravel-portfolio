@extends('layouts.app')

@section('title', 'سفارش ثبت شد')

@section('content')
    <section class="section container">
        <div class="success-card reveal">
            <span class="success-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            </span>
            <h1>سفارشت با موفقیت ثبت شد</h1>
            <p>{{ $order->customer_name }} عزیز، ممنون از خریدت از نوا شاپ.
               وضعیت سفارشت «{{ $order->statusLabel() }}» است.</p>
            <div class="order-code-box">
                <span>کد سفارش شما</span>
                <strong>{{ \App\Support\Fa::digits($order->id) }}</strong>
                <small>برای پیگیری سفارش، این کد و شماره موبایلتان را نگه دارید.</small>
            </div>

            <div class="success-items">
                @foreach ($order->items as $item)
                    <div class="summary-row">
                        <span>{{ $item->product->name }} × {{ \App\Support\Fa::digits($item->quantity) }}</span>
                        <strong>{{ \App\Support\Fa::money($item->price * $item->quantity) }}</strong>
                    </div>
                @endforeach
                @if ($order->discount > 0)
                    <div class="summary-row summary-discount">
                        <span>تخفیف کد {{ $order->coupon_code }}</span>
                        <strong>− {{ \App\Support\Fa::money($order->discount) }}</strong>
                    </div>
                @endif
                <div class="summary-row summary-total">
                    <span>مبلغ سفارش</span>
                    <strong>{{ \App\Support\Fa::money($order->total) }}</strong>
                </div>
                <div class="summary-row">
                    <span>گیرنده</span>
                    <strong>{{ $order->customer_name }} — <span dir="ltr">{{ \App\Support\Fa::digits($order->phone) }}</span></strong>
                </div>
                <div class="summary-row">
                    <span>نشانی</span>
                    <strong>{{ $order->address }}</strong>
                </div>
            </div>

            <button type="button" class="btn btn-ghost btn-lg" data-print-invoice>چاپ فاکتور</button>
            <a class="btn btn-primary btn-lg" href="{{ route('shop.index') }}">ادامه‌ی خرید</a>
            <a class="btn btn-ghost btn-lg" href="{{ route('orders.track') }}">پیگیری سفارش</a>
        </div>
    </section>
    @include('partials.invoice')
@endsection
