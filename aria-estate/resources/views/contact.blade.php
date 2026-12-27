@extends('layouts.app')

@section('title', 'تماس با ما | آریا استیت')

@section('content')
<section class="page-hero">
    <div class="container">
        <span class="section-eyebrow">تماس با ما</span>
        <h1>گفت‌وگو را شروع کنیم</h1>
        <p>برای خرید، فروش، اجاره یا کارشناسی رایگان ملک، پیام بگذارید؛ حداکثر تا پایان روز کاری پاسخ می‌دهیم.</p>
    </div>
</section>

<section class="section section-tight">
    <div class="container contact-layout">
        <div class="contact-info reveal">
            <div class="contact-item">
                <h3>دفتر تبریز</h3>
                <p>ولیعصر، خیابان پروین اعتصامی، ساختمان آریا، طبقه همکف</p>
            </div>
            <div class="contact-item">
                <h3>تلفن</h3>
                <p dir="ltr" class="ltr-text">۰۴۱ - ۳۳۳۳ ۳۳۳۳</p>
                <p>شنبه تا پنجشنبه، ۹ صبح تا ۹ شب</p>
            </div>
            <div class="contact-item">
                <h3>ایمیل</h3>
                <p>info@ariaestate.ir</p>
            </div>
        </div>

        <div class="inquiry-box reveal">
            <h3>ارسال پیام</h3>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <form method="POST" action="{{ route('contact.store') }}">
                @csrf
                <label>نام و نام خانوادگی
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="مثلاً سارا رضایی">
                </label>
                @error('name')<span class="field-error">{{ $message }}</span>@enderror

                <label>شماره موبایل
                    <input type="tel" name="phone" value="{{ old('phone') }}" required placeholder="09123456789" dir="ltr" class="ltr-input">
                </label>
                @error('phone')<span class="field-error">{{ $message }}</span>@enderror

                <label>پیام شما
                    <textarea name="message" rows="5" required placeholder="دنبال چه ملکی هستید یا ملک‌تان را برای فروش دارید؟">{{ old('message') }}</textarea>
                </label>
                @error('message')<span class="field-error">{{ $message }}</span>@enderror

                <button type="submit" class="btn btn-gold btn-block">ارسال پیام</button>
            </form>
        </div>
    </div>
</section>
@endsection
