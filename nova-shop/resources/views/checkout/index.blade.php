@extends('layouts.app')

@section('title', 'ثبت سفارش')

@section('content')
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">تسویه و ارسال</span>
            <h1>ثبت سفارش</h1>
            <p>اطلاعات گیرنده رو وارد کن تا سفارشت رو آماده‌ی ارسال کنیم.</p>
        </div>
    </section>

    <section class="section container">
        <div class="cart-layout">
            <form class="checkout-form reveal" action="{{ route('checkout.store') }}" method="post" novalidate>
                @csrf
                <h2>اطلاعات گیرنده</h2>

                <label class="field">
                    <span>نام و نام خانوادگی</span>
                    <input type="text" name="customer_name" value="{{ old('customer_name') }}"
                           placeholder="مثلاً سارا محمدی" required>
                    @error('customer_name') <small class="field-error">{{ $message }}</small> @enderror
                </label>

                <label class="field">
                    <span>شماره موبایل</span>
                    <input type="tel" name="phone" value="{{ old('phone') }}" dir="ltr" class="ltr-input"
                           placeholder="09123456789" required>
                    @error('phone') <small class="field-error">{{ $message }}</small> @enderror
                </label>

                <label class="field">
                    <span>نشانی پستی</span>
                    <textarea name="address" rows="3" placeholder="استان، شهر، خیابان، پلاک و واحد" required>{{ old('address') }}</textarea>
                    @error('address') <small class="field-error">{{ $message }}</small> @enderror
                </label>

                <button class="btn btn-primary btn-block btn-lg" type="submit">ثبت نهایی سفارش</button>
                <p class="form-note">پرداخت در این نسخه‌ی نمایشی به‌صورت ثبت سفارش انجام می‌شود و درگاه پرداخت ندارد.</p>
            </form>

            <aside class="summary-card reveal">
                <h2>سفارش شما</h2>
                @foreach ($lines as $line)
                    <div class="summary-row">
                        <span>{{ $line['product']->name }} × {{ \App\Support\Fa::digits($line['quantity']) }}</span>
                        <strong>{{ \App\Support\Fa::money($line['subtotal']) }}</strong>
                    </div>
                @endforeach
                <div class="summary-row">
                    <span>جمع کالاها</span>
                    <strong>{{ \App\Support\Fa::money($total) }}</strong>
                </div>
                @if ($discount > 0)
                    <div class="summary-row summary-discount">
                        <span>تخفیف کد {{ $coupon }}</span>
                        <strong>− {{ \App\Support\Fa::money($discount) }}</strong>
                    </div>
                @endif
                <div class="summary-row summary-total">
                    <span>مبلغ قابل پرداخت</span>
                    <strong>{{ \App\Support\Fa::money($total - $discount) }}</strong>
                </div>
                <a class="btn btn-ghost btn-block" href="{{ route('cart.index') }}">بازگشت به سبد خرید</a>
            </aside>
        </div>
    </section>
@endsection
