@extends('layouts.app')

@section('title', 'پیگیری سفارش')

@section('content')
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">پیگیری سفارش</span>
            <h1>سفارشت کجاست؟</h1>
            <p>کد سفارش و شماره موبایلی که هنگام خرید وارد کردی رو بزن تا وضعیت سفارشت رو ببینی.</p>
        </div>
    </section>

    <section class="section container">
        <div class="track-layout">
            <form class="checkout-form reveal" action="{{ route('orders.track.search') }}" method="post" novalidate>
                @csrf
                <h2>اطلاعات سفارش</h2>
                <label class="field">
                    <span>کد سفارش</span>
                    <input type="text" name="order_code" value="{{ old('order_code') }}" inputmode="numeric"
                           placeholder="مثلاً ۱۲" required>
                    @error('order_code') <small class="field-error">{{ $message }}</small> @enderror
                </label>
                <label class="field">
                    <span>شماره موبایل</span>
                    <input type="tel" name="phone" value="{{ old('phone') }}" dir="ltr" class="ltr-input"
                           placeholder="09123456789" required>
                    @error('phone') <small class="field-error">{{ $message }}</small> @enderror
                </label>
                <button class="btn btn-primary btn-block btn-lg" type="submit">پیگیری سفارش</button>
            </form>

            <div>
                @if ($order)
                    @php
                        $steps = ['pending' => 'در حال پردازش', 'processing' => 'در حال آماده‌سازی', 'shipped' => 'ارسال‌شده', 'delivered' => 'تحویل‌شده'];
                        $stepKeys = array_keys($steps);
                        $currentIndex = array_search($order->status, $stepKeys, true);
                    @endphp
                    <div class="summary-card reveal">
                        <h2>سفارش {{ \App\Support\Fa::digits($order->id) }}</h2>
                        <p class="track-status">وضعیت فعلی: <strong>{{ $order->statusLabel() }}</strong></p>

                        @if ($currentIndex !== false)
                            <ol class="order-steps">
                                @foreach ($steps as $key => $label)
                                    <li @class(['done' => array_search($key, $stepKeys, true) <= $currentIndex])>
                                        <span class="step-dot" aria-hidden="true"></span>
                                        {{ $label }}
                                    </li>
                                @endforeach
                            </ol>
                        @endif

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
                            <strong>{{ $order->customer_name }}</strong>
                        </div>
                        <div class="summary-row">
                            <span>نشانی</span>
                            <strong>{{ $order->address }}</strong>
                        </div>
                        <button type="button" class="btn btn-primary btn-block" data-print-invoice>چاپ فاکتور</button>
                    </div>
                    @include('partials.invoice')
                @elseif ($searched)
                    <div class="empty-state reveal">
                        <h2>سفارشی پیدا نشد</h2>
                        <p>کد سفارش یا شماره موبایل رو اشتباه وارد کردی؛ دوباره بررسی کن.</p>
                    </div>
                @else
                    <div class="empty-state reveal">
                        <h2>منتظر کد سفارشت هستیم</h2>
                        <p>کد سفارش رو بعد از ثبت خرید، در صفحه‌ی تأیید سفارش می‌بینی.</p>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
