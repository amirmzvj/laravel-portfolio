@extends('layouts.app')

@section('title', 'سبد خرید')

@section('content')
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">سبد خرید</span>
            <h1>سبد خرید شما</h1>
        </div>
    </section>

    <section class="section container">
        @if ($lines->isEmpty())
            <div class="empty-state reveal">
                <h2>سبد خریدت خالیه</h2>
                <p>هنوز کالایی انتخاب نکردی؛ یه سر به فروشگاه بزن.</p>
                <a class="btn btn-primary btn-lg" href="{{ route('shop.index') }}">رفتن به فروشگاه</a>
            </div>
        @else
            <div class="cart-layout">
                <form action="{{ route('cart.update') }}" method="post" class="cart-items reveal">
                    @csrf
                    @foreach ($lines as $line)
                        @php $product = $line['product']; @endphp
                        <article class="cart-row">
                            <a href="{{ route('products.show', $product) }}">
                                <img src="{{ $product->image }}" alt="{{ $product->name }}">
                            </a>
                            <div class="cart-row-info">
                                <span class="product-category">{{ $product->category->name }}</span>
                                <h3><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></h3>
                                <span class="unit-price">{{ \App\Support\Fa::money($product->price) }}</span>
                            </div>
                            <div class="qty-stepper" data-stepper>
                                <button type="button" data-step="-1" aria-label="کم کردن تعداد">−</button>
                                <input type="number" name="quantities[{{ $product->id }}]"
                                       value="{{ $line['quantity'] }}" min="0" max="{{ $product->stock }}"
                                       aria-label="تعداد {{ $product->name }}">
                                <button type="button" data-step="1" aria-label="زیاد کردن تعداد">+</button>
                            </div>
                            <strong class="cart-row-total">{{ \App\Support\Fa::money($line['subtotal']) }}</strong>
                            <button class="remove-btn" type="submit" form="remove-{{ $product->id }}"
                                    aria-label="حذف {{ $product->name }} از سبد">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M8 6V4h8v2m1 0-1 14H8L7 6m4 5v6m4-6v6"/></svg>
                            </button>
                        </article>
                    @endforeach
                    <button class="btn btn-ghost" type="submit">به‌روزرسانی تعدادها</button>
                </form>

                @foreach ($lines as $line)
                    <form id="remove-{{ $line['product']->id }}" action="{{ route('cart.remove', $line['product']) }}" method="post" hidden>
                        @csrf
                    </form>
                @endforeach

                <aside class="summary-card reveal">
                    <h2>خلاصه‌ی سفارش</h2>
                    <div class="summary-row"><span>جمع کالاها</span><strong>{{ \App\Support\Fa::money($total) }}</strong></div>
                    @if ($discount > 0)
                        <div class="summary-row summary-discount">
                            <span>تخفیف کد {{ $coupon }}</span>
                            <strong>− {{ \App\Support\Fa::money($discount) }}</strong>
                        </div>
                    @endif
                    @php $payable = $total - $discount; @endphp
                    <div class="summary-row"><span>هزینه‌ی ارسال</span><strong>{{ $payable >= 500000 ? 'رایگان' : \App\Support\Fa::money(49000) }}</strong></div>
                    <div class="summary-row summary-total">
                        <span>مبلغ قابل پرداخت</span>
                        <strong>{{ \App\Support\Fa::money($payable + ($payable >= 500000 ? 0 : 49000)) }}</strong>
                    </div>

                    @if ($coupon)
                        <div class="coupon-applied">
                            <span>کد تخفیف <strong dir="ltr">{{ $coupon }}</strong> فعال است</span>
                            <form action="{{ route('cart.coupon.remove') }}" method="post">
                                @csrf
                                <button type="submit" class="coupon-remove">حذف کد</button>
                            </form>
                        </div>
                    @else
                        <form class="coupon-form" action="{{ route('cart.coupon.apply') }}" method="post">
                            @csrf
                            <input type="text" name="coupon_code" dir="ltr" placeholder="کد تخفیف" aria-label="کد تخفیف">
                            <button class="btn btn-ghost" type="submit">اعمال کد</button>
                        </form>
                        @error('coupon_code') <small class="field-error">{{ $message }}</small> @enderror
                    @endif
                    <p class="coupon-hint">
                        کدهای جشنواره: <strong dir="ltr">NOVA10</strong> (۱۰٪ تخفیف) و
                        <strong dir="ltr">WELCOME15</strong> (۱۵٪ تخفیف برای خرید بالای ۲ میلیون تومان)
                    </p>
                    <a class="btn btn-primary btn-block btn-lg" href="{{ route('checkout.index') }}">ادامه و ثبت سفارش</a>
                    <a class="btn btn-ghost btn-block" href="{{ route('shop.index') }}">ادامه‌ی خرید</a>
                </aside>
            </div>
        @endif
    </section>
@endsection
