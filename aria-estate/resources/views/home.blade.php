@extends('layouts.app')

@section('title', 'آریا استیت | املاک لوکس تبریز و تهران')

@section('content')
<section class="hero">
    <div class="hero-bg"></div>
    <div class="container hero-content">
        <span class="hero-eyebrow reveal">املاک لوکس تبریز و تهران</span>
        <h1 class="reveal">خانه‌ای در شأن<br><span class="gold-text">زندگی شما</span></h1>
        <p class="hero-lead reveal">پنت‌هاوس، ویلا و آپارتمان‌های منتخب در بهترین محله‌های تبریز و تهران؛ با مشاورانی که بازار را می‌شناسند و تا تحویل سند کنارتان هستند.</p>

        <form class="hero-search reveal" method="GET" action="{{ route('properties.index') }}">
            <div class="search-tabs" role="tablist">
                <label><input type="radio" name="transaction" value="sale" checked><span>خرید</span></label>
                <label><input type="radio" name="transaction" value="rent"><span>رهن و اجاره</span></label>
            </div>
            <div class="search-row">
                <input type="text" name="q" placeholder="محله یا شهر را جستجو کنید؛ مثلاً ولیعصر">
                <select name="type" aria-label="نوع ملک">
                    <option value="">همه نوع‌ها</option>
                    @foreach (\App\Models\Property::TYPES as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                <select name="min_rooms" aria-label="حداقل اتاق خواب">
                    <option value="">اتاق خواب</option>
                    @for ($i = 1; $i <= 5; $i++)
                        <option value="{{ $i }}">{{ \App\Support\Fa::digits($i) }} خواب به بالا</option>
                    @endfor
                </select>
                <button type="submit" class="btn btn-gold">جستجو</button>
            </div>
        </form>

        <div class="hero-stats reveal">
            <div><strong class="stat-count" data-count="{{ $stats['properties'] }}" data-suffix="+">{{ \App\Support\Fa::number($stats['properties']) }}+</strong><span>ملک فعال</span></div>
            <div><strong class="stat-count" data-count="{{ $stats['deals'] }}" data-suffix="+">{{ \App\Support\Fa::number($stats['deals']) }}+</strong><span>معامله موفق</span></div>
            <div><strong class="stat-count" data-count="{{ $stats['neighborhoods'] }}">{{ \App\Support\Fa::number($stats['neighborhoods']) }}</strong><span>محله منتخب</span></div>
            <div><strong class="stat-count" data-count="{{ $stats['agents'] }}">{{ \App\Support\Fa::number($stats['agents']) }}</strong><span>مشاور متخصص</span></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head reveal">
            <span class="section-eyebrow">منتخب آریا</span>
            <h2>املاک ویژه این هفته</h2>
            <p>دست‌چینی از بهترین فایل‌های فروش و اجاره که کارشناسان ما شخصاً بازدید و قیمت‌گذاری کرده‌اند.</p>
        </div>

        <div class="property-grid">
            @foreach ($featured as $property)
                @include('partials.property-card', ['property' => $property])
            @endforeach
        </div>

        <div class="section-cta reveal">
            <a href="{{ route('properties.index') }}" class="btn btn-outline">مشاهده همه املاک</a>
        </div>
    </div>
</section>

@if ($recentlyViewed->isNotEmpty())
<section class="section section-tight recently-section">
    <div class="container">
        @include('partials.recently-viewed')
    </div>
</section>
@endif

<section class="section section-dark">
    <div class="container">
        <div class="section-head reveal">
            <span class="section-eyebrow">محله‌ها</span>
            <h2>کجا زندگی می‌کنید؟</h2>
            <p>از خیابان‌های درختی ولیعصر تا برج‌های رشدیه؛ هر محله شخصیت خودش را دارد.</p>
        </div>

        <div class="hood-map reveal" role="navigation" aria-label="نقشه‌ی شماتیک محله‌ها">
            <svg class="hood-map-lines" viewBox="0 0 1200 520" preserveAspectRatio="none" aria-hidden="true">
                <path d="M-20 390 C 220 300, 360 430, 600 330 S 980 180, 1220 240" />
                <path d="M-20 150 C 260 220, 470 90, 720 170 S 1040 330, 1220 300" />
                <path d="M180 -20 C 260 160, 150 330, 300 540" />
                <path d="M640 -20 C 580 150, 720 320, 640 540" />
                <path d="M1010 -20 C 940 170, 1080 340, 990 540" />
            </svg>
            <div class="neighborhood-grid">
                @foreach ($neighborhoods as $hood)
                    <a class="neighborhood-card reveal" href="{{ route('properties.index', ['q' => $hood->neighborhood]) }}"
                       aria-label="املاک محله‌ی {{ $hood->neighborhood }}">
                        <span class="hood-pin" aria-hidden="true">⌖</span>
                        <span class="neighborhood-city">{{ $hood->city }}</span>
                        <h3>{{ $hood->neighborhood }}</h3>
                        <span class="neighborhood-count">{{ \App\Support\Fa::number($hood->total) }} ملک فعال</span>
                        @if ($hood->avg_per_meter)
                            <span class="hood-avg">میانگین هر متر: {{ \App\Support\Fa::moneyShort($hood->avg_per_meter) }}</span>
                            <span class="hood-bar" aria-hidden="true">
                                <span style="width: {{ $maxAvgPerMeter ? max(8, round($hood->avg_per_meter / $maxAvgPerMeter * 100)) : 0 }}%"></span>
                            </span>
                        @endif
                        <span class="hood-cta">مشاهده املاک ←</span>
                    </a>
                @endforeach
            </div>
        </div>
        <p class="hood-map-note reveal">نقشه شماتیک است؛ طول نوار هر محله میانگین قیمت هر متر آن را نسبت به گران‌ترین محله نشان می‌دهد.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head reveal">
            <span class="section-eyebrow">خدمات ما</span>
            <h2>چرا آریا استیت؟</h2>
        </div>

        <div class="services-grid">
            <div class="service-card reveal">
                <span class="service-icon">◆</span>
                <h3>فایل‌های منتخب و واقعی</h3>
                <p>هر ملک قبل از انتشار توسط کارشناس ما بازدید، عکاسی و قیمت‌گذاری می‌شود؛ بدون آگهی تکراری و قیمت غیرواقعی.</p>
            </div>
            <div class="service-card reveal">
                <span class="service-icon">⬢</span>
                <h3>مشاوره سرمایه‌گذاری</h3>
                <p>تحلیل بازده اجاره، رشد قیمت محله و مقایسه گزینه‌ها تا خریدتان فقط یک خانه نباشد؛ یک سرمایه‌گذاری مطمئن باشد.</p>
            </div>
            <div class="service-card reveal">
                <span class="service-icon">⬣</span>
                <h3>همراهی حقوقی تا سند</h3>
                <p>بررسی سند، تنظیم مبایعه‌نامه و پیگیری مراحل محضر با تیم حقوقی آریا؛ بدون دردسر و با خیال راحت.</p>
            </div>
            <div class="service-card reveal">
                <span class="service-icon">✦</span>
                <h3>فروش اختصاصی ملک شما</h3>
                <p>عکاسی حرفه‌ای، معرفی به خریداران منتخب و مذاکره تخصصی برای فروش سریع‌تر و با قیمت بهتر.</p>
            </div>
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="container">
        <div class="section-head reveal">
            <span class="section-eyebrow">مشاوران</span>
            <h2>با تیم آریا آشنا شوید</h2>
        </div>

        <div class="agents-grid">
            @foreach ($agents as $agent)
                <article class="agent-card reveal">
                    <img src="{{ $agent->avatar }}" alt="{{ $agent->name }}" loading="lazy">
                    <h3>{{ $agent->name }}</h3>
                    <p>{{ $agent->bio }}</p>
                    <div class="agent-card-meta">
                        <span>{{ \App\Support\Fa::number($agent->deals_count) }} معامله موفق</span>
                        <a href="tel:{{ $agent->phone }}">{{ \App\Support\Fa::digits($agent->phone) }}</a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head reveal">
            <span class="section-eyebrow">نظر مشتریان</span>
            <h2>حرف‌های کسانی که با ما خانه‌دار شدند</h2>
        </div>

        <div class="testimonials-grid">
            <blockquote class="testimonial reveal">
                <p>«سه ماه دنبال پنت‌هاوس در ولیعصر بودیم و همه‌جا قیمت‌های غیرواقعی می‌دیدیم. آریا استیت دقیقاً همان چیزی را پیدا کرد که می‌خواستیم، با قیمتی که کارشناسی‌شده بود.»</p>
                <footer>خانواده رضایی — خریدار پنت‌هاوس ولیعصر</footer>
            </blockquote>
            <blockquote class="testimonial reveal">
                <p>«ویلای ائل‌گلی ما ظرف ۴۰ روز و بالاتر از قیمتی که خودمان در نظر داشتیم فروش رفت. عکاسی و معرفی به خریدار منتخب واقعاً تفاوت ایجاد کرد.»</p>
                <footer>مهندس احمدی — فروشنده ویلا</footer>
            </blockquote>
            <blockquote class="testimonial reveal">
                <p>«برای اسکان مدیران شرکت، واحد مبله در رشدیه را در کمتر از یک هفته تحویل گرفتیم. پیگیری و پاسخ‌گویی تیم اجاره فوق‌العاده بود.»</p>
                <footer>مدیر منابع انسانی یک شرکت بازرگانی</footer>
            </blockquote>
        </div>
    </div>
</section>


@php
    $faqs = [
        ['چطور برای بازدید یک ملک وقت رزرو کنم؟',
         'وارد صفحه همان ملک شوید و در فرم «رزرو بازدید»، یکی از ۷ روز آینده و یک بازه ساعتی را انتخاب کنید. مشاور ملک برای تأیید نهایی با شما تماس می‌گیرد.'],
        ['کمیسیون و هزینه‌های جانبی خرید چقدر است؟',
         'مشاوره و کارشناسی اولیه رایگان است. کمیسیون طبق تعرفه رسمی و قرارداد محاسبه و قبل از امضا شفاف اعلام می‌شود. هزینه‌های جانبی مثل مالیات نقل‌وانتقال و هزینه دفترخانه را هم مشاور قبل از معامله برایتان برآورد می‌کند.'],
        ['قیمت ملکم را چطور برآورد کنم؟',
         'در صفحه «برآورد قیمت» محله، متراژ، تعداد خواب و سال ساخت را وارد کنید تا بر اساس میانگین قیمت هر متر همان محله، بازه قیمت را زنده ببینید. برای قیمت‌گذاری دقیق، کارشناسی حضوری ما رایگان است.'],
        ['برای خرید ملک چقدر وام می‌توانم بگیرم؟',
         'در صفحه هر ملک فروشی ماشین‌حساب اقساط داریم؛ پیش‌پرداخت، مدت و نرخ سود را تنظیم کنید تا قسط ماهانه را ببینید. در صفحه برآورد قیمت هم می‌توانید برعکس حساب کنید: با قسط ماهانه دلخواهتان، حداکثر وام و بودجه خرید چقدر می‌شود.'],
        ['می‌خواهم ملکم را بفروشم؛ از کجا شروع کنم؟',
         'از صفحه تماس درخواست کارشناسی رایگان ثبت کنید. بعد از قیمت‌گذاری، عکاسی حرفه‌ای انجام می‌شود و ملک به خریداران منتخب آریا معرفی می‌شود؛ تا تحویل سند هم کنارتان هستیم.'],
        ['در چه شهرها و محله‌هایی ملک دارید و ساعت کاری‌تان چیست؟',
         'در تبریز (ولیعصر، رشدیه، ائل‌گلی، زعفرانیه، باغمیشه) و تهران (فرشته، سعادت‌آباد، شهرک غرب) فایل فعال داریم. دفتر ما شنبه تا پنجشنبه ۹ صبح تا ۹ شب باز است و دستیار آنلاین سایت شبانه‌روزی پاسخ‌گوست.'],
    ];
    $faqJsonLd = json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect($faqs)->map(fn ($faq) => [
            '@type' => 'Question',
            'name' => $faq[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq[1]],
        ])->all(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
@endphp

@push('head')
    <script type="application/ld+json">{!! $faqJsonLd !!}</script>
@endpush

<section class="section section-soft faq-section">
    <div class="container">
        <div class="section-head reveal">
            <span class="section-eyebrow">پرسش‌های متداول</span>
            <h2>سؤال‌هایی که زیاد از ما می‌پرسند</h2>
            <p>پاسخ کوتاه و شفاف؛ برای جزئیات بیشتر، دستیار آنلاین پایین صفحه یا مشاوران ما در دسترس‌اند.</p>
        </div>

        <div class="faq-list">
            @foreach ($faqs as $index => $faq)
                <div class="faq-item reveal">
                    <h3>
                        <button type="button" class="faq-question" id="faqQuestion{{ $index }}"
                                aria-expanded="false" aria-controls="faqPanel{{ $index }}">
                            <span>{{ $faq[0] }}</span>
                            <span class="faq-chevron" aria-hidden="true">⌄</span>
                        </button>
                    </h3>
                    <div class="faq-panel" id="faqPanel{{ $index }}" role="region"
                         aria-labelledby="faqQuestion{{ $index }}" hidden>
                        <p>{{ $faq[1] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="cta-band">
    <div class="container cta-inner reveal">
        <div>
            <h2>ملکی برای فروش دارید؟</h2>
            <p>کارشناسی و قیمت‌گذاری رایگان ملک شما توسط تیم آریا؛ بدون تعهد.</p>
        </div>
        <a href="{{ route('contact') }}" class="btn btn-gold btn-lg">درخواست کارشناسی رایگان</a>
    </div>
</section>
@endsection
