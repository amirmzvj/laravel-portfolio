@extends('layouts.app')

@section('title', 'درباره ما | آریا استیت')

@section('content')
<section class="page-hero">
    <div class="container">
        <span class="section-eyebrow">درباره آریا استیت</span>
        <h1>از سال ۱۳۹۲، کنار خانه‌های تبریز</h1>
        <p>آریا استیت با یک باور ساده شروع شد: معامله‌ی ملک باید شفاف، دقیق و بدون استرس باشد.</p>
    </div>
</section>

<section class="section section-tight">
    <div class="container about-layout">
        <div class="about-text reveal">
            <h2>قصه‌ی ما</h2>
            <p>ما کارمان را از یک دفتر کوچک در ولیعصر تبریز شروع کردیم و امروز در تبریز و تهران، خریداران و فروشندگان املاک لوکس را همراهی می‌کنیم. تفاوت ما در یک چیز است: هر فایل را قبل از انتشار شخصاً بازدید می‌کنیم، سند و شرایطش را بررسی می‌کنیم و قیمتش را بر اساس معاملات واقعی همان محله می‌گذاریم.</p>
            <p>برای همین، مشتریان ما به‌جای گشتن میان صدها آگهی تکراری، چند گزینه‌ی دقیق می‌بینند که واقعاً به نیاز و بودجه‌شان می‌خورد؛ و فروشندگان، ملکشان را به خریداران منتخب و آماده‌ی معامله معرفی‌شده می‌بینند.</p>

            <div class="about-values">
                <div class="service-card">
                    <span class="service-icon">◆</span>
                    <h3>شفافیت قیمت</h3>
                    <p>قیمت هر ملک بر اساس داده‌ی معاملات واقعی محله کارشناسی می‌شود، نه حدس و گمان.</p>
                </div>
                <div class="service-card">
                    <span class="service-icon">⬢</span>
                    <h3>فایل واقعی</h3>
                    <p>بدون آگهی صوری و تکراری؛ هرچه در سایت می‌بینید، موجود و قابل بازدید است.</p>
                </div>
                <div class="service-card">
                    <span class="service-icon">✦</span>
                    <h3>همراهی تا سند</h3>
                    <p>از اولین بازدید تا تحویل سند در محضر، یک مشاور مشخص پاسخ‌گوی شماست.</p>
                </div>
            </div>
        </div>

        <div class="about-media reveal">
            <img src="/images/photo-1600607687939-ce8a6c25118c.jpg" alt="دفتر آریا استیت" loading="lazy">
            <div class="about-media-card">
                <strong>{{ \App\Support\Fa::digits(12) }}+ سال</strong>
                <span>تجربه در بازار املاک لوکس شمال‌غرب کشور</span>
            </div>
        </div>
    </div>
</section>

<section class="cta-band">
    <div class="container cta-inner reveal">
        <div>
            <h2>برای خرید یا فروش آماده‌اید؟</h2>
            <p>همین امروز با یکی از مشاوران ما صحبت کنید.</p>
        </div>
        <a href="{{ route('agents.index') }}" class="btn btn-gold btn-lg">مشاهده مشاوران</a>
    </div>
</section>
@endsection
