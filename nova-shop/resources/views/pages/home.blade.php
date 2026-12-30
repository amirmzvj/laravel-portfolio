@extends('layouts.app')

@section('title', 'خانه')

@section('content')
    <section class="hero">
        <div class="container hero-grid">
            <div class="hero-copy reveal">
                <span class="eyebrow">جشنواره‌ی فروش نوا شاپ</span>
                <h1>هر چیزی که دوست داری،<br><span class="gradient-text">یک کلیک با تو فاصله داره</span></h1>
                <p>از جدیدترین گجت‌ها تا مد و دکوراسیون؛ کالای اصل با ضمانت، ارسال سریع به سراسر کشور و پرداخت امن.</p>
                <div class="hero-actions">
                    <a class="btn btn-primary btn-lg" href="{{ route('shop.index') }}">شروع خرید</a>
                    <a class="btn btn-ghost btn-lg" href="{{ route('shop.index', ['only_discount' => 1]) }}">پیشنهادهای شگفت‌انگیز</a>
                </div>
                <div class="trending-searches">
                    <span>جستجوهای پرطرفدار:</span>
                    @foreach (['هدفون', 'ساعت هوشمند', 'ایربادز', 'عطر', 'کفش رانینگ'] as $term)
                        <a href="{{ route('shop.index', ['q' => $term]) }}">{{ $term }}</a>
                    @endforeach
                </div>
                <ul class="hero-stats">
                    <li><strong>{{ \App\Support\Fa::digits('۱۲۰') }}+</strong><span>هزار مشتری</span></li>
                    <li><strong>{{ \App\Support\Fa::rating(4.8) }}</strong><span>امتیاز رضایت</span></li>
                    <li><strong>{{ \App\Support\Fa::digits('۲۴') }} ساعته</strong><span>ارسال سریع</span></li>
                </ul>
            </div>
            <div class="hero-media reveal">
                <img src="/images/photo-1441986300917-64674bd600d8.jpg"
                     alt="ویترین فروشگاه نوا شاپ">
                <div class="hero-card hero-card-top">
                    <strong>ارسال رایگان</strong>
                    <span>برای سفارش‌های بالای ۵۰۰ هزار تومان</span>
                </div>
                <div class="hero-card hero-card-bottom">
                    <strong>۷ روز مهلت بازگشت</strong>
                    <span>بدون قید و شرط</span>
                </div>
            </div>
        </div>
    </section>

    <section class="section container">
        <div class="section-head reveal">
            <div>
                <span class="eyebrow">دسته‌بندی‌ها</span>
                <h2>بر اساس سلیقه‌ات خرید کن</h2>
            </div>
            <a class="text-link" href="{{ route('shop.index') }}">مشاهده‌ی همه‌ی کالاها ←</a>
        </div>
        <div class="category-grid">
            @foreach ($categories as $category)
                <a class="category-tile reveal" href="{{ route('shop.index', ['category' => $category->slug]) }}">
                    <img src="{{ $category->image }}" alt="{{ $category->name }}" loading="lazy">
                    <span class="category-info">
                        <strong>{{ $category->name }}</strong>
                        <small>{{ \App\Support\Fa::digits($category->products_count) }} کالا</small>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    @if ($amazing->isNotEmpty())
        <section class="section section-amazing">
            <div class="container">
                <div class="section-head reveal">
                    <div>
                        <span class="eyebrow eyebrow-hot">پیشنهاد شگفت‌انگیز</span>
                        <h2>تخفیف‌های داغ این هفته</h2>
                    </div>
                    <a class="text-link" href="{{ route('shop.index', ['only_discount' => 1]) }}">همه‌ی تخفیف‌ها ←</a>
                </div>
                <div class="product-grid">
                    @foreach ($amazing as $product)
                        @include('partials.product-card', ['product' => $product, 'showStockProgress' => true])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section section-alt">
        <div class="container">
            <div class="section-head reveal">
                <div>
                    <span class="eyebrow">منتخب نوا شاپ</span>
                    <h2>کالاهای ویژه</h2>
                </div>
                <a class="text-link" href="{{ route('shop.index', ['sort' => 'best-selling']) }}">پرفروش‌ترین‌ها ←</a>
            </div>
            <div class="product-grid">
                @foreach ($featured as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </div>
    </section>

    <section class="container">
        <div class="discount-banner reveal">
            <div>
                <span class="eyebrow eyebrow-light">فقط تا پایان هفته</span>
                <h2>تا {{ \App\Support\Fa::digits('۳۰') }}٪ تخفیف روی کالاهای منتخب</h2>
                <p>فرصت رو از دست نده؛ موجودی پیشنهادهای شگفت‌انگیز محدوده.</p>
                <div class="countdown" data-countdown aria-label="زمان باقی‌مانده تا پایان جشنواره">
                    <span class="countdown-label">پایان جشنواره تا:</span>
                    <span class="countdown-box"><strong data-cd="days">۰</strong><small>روز</small></span>
                    <span class="countdown-sep">:</span>
                    <span class="countdown-box"><strong data-cd="hours">۰۰</strong><small>ساعت</small></span>
                    <span class="countdown-sep">:</span>
                    <span class="countdown-box"><strong data-cd="minutes">۰۰</strong><small>دقیقه</small></span>
                    <span class="countdown-sep">:</span>
                    <span class="countdown-box"><strong data-cd="seconds">۰۰</strong><small>ثانیه</small></span>
                </div>
            </div>
            <a class="btn btn-light btn-lg" href="{{ route('shop.index', ['only_discount' => 1]) }}">دیدن تخفیف‌ها</a>
        </div>
    </section>

    <section class="section container">
        <div class="section-head reveal">
            <div>
                <span class="eyebrow">محبوب مشتری‌ها</span>
                <h2>پرفروش‌ترین کالاها</h2>
            </div>
        </div>
        <div class="product-grid">
            @foreach ($bestSellers as $product)
                @include('partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </section>


    <section class="section container">
        <div class="wheel-section reveal">
            <div class="wheel-copy">
                <span class="eyebrow eyebrow-hot">گردونه‌ی شانس</span>
                <h2>شانست رو امتحان کن، کد تخفیف ببر!</h2>
                <p>هر روز یک بار می‌تونی گردونه رو بچرخونی. شاید کد تخفیف ۱۰ یا ۱۵ درصدی مهمون ما باشی.</p>
                <button type="button" class="btn btn-primary btn-lg" id="wheelSpinBtn">چرخاندن گردونه</button>
                <p class="wheel-result" id="wheelResult" role="status"></p>
                <div class="wheel-code" id="wheelCode" hidden>
                    <code id="wheelCodeText" dir="ltr"></code>
                    <button type="button" class="btn btn-ghost" id="wheelCopyBtn">کپی کد</button>
                </div>
            </div>
            <div class="wheel-wrap" aria-hidden="true">
                <span class="wheel-pointer"></span>
                <div class="wheel" id="fortuneWheel">
                    <span class="wheel-label" style="--a:0deg">۱۰٪ تخفیف</span>
                    <span class="wheel-label" style="--a:60deg">پوچ</span>
                    <span class="wheel-label" style="--a:120deg">۱۵٪ تخفیف</span>
                    <span class="wheel-label" style="--a:180deg">پوچ</span>
                    <span class="wheel-label" style="--a:240deg">۱۰٪ تخفیف</span>
                    <span class="wheel-label" style="--a:300deg">پوچ</span>
                    <span class="wheel-center">نوا</span>
                </div>
            </div>
        </div>
    </section>

    @include('partials.recently-viewed')

    <section class="section section-alt">
        <div class="container">
            <div class="section-head reveal">
                <div>
                    <span class="eyebrow">نظر مشتری‌ها</span>
                    <h2>مشتری‌هامون چی می‌گن؟</h2>
                </div>
            </div>
            <div class="testimonial-grid">
                @foreach ([
                    ['سارا محمدی', 'تهران', 'هدفون رو دوشنبه سفارش دادم، چهارشنبه دستم بود. بسته‌بندی عالی و کیفیت صدا فوق‌العاده‌ست.'],
                    ['امیر رضایی', 'تبریز', 'قیمت‌ها نسبت به بازار بهتره و پشتیبانی خیلی سریع جواب می‌ده. حتماً دوباره خرید می‌کنم.'],
                    ['نگار کریمی', 'اصفهان', 'یه کالا رو اشتباه سفارش داده بودم، بدون هیچ دردسری برگشت خورد و پولم سریع برگشت.'],
                ] as [$name, $city, $text])
                    <figure class="testimonial reveal">
                        <div class="stars" aria-label="امتیاز پنج از پنج">★★★★★</div>
                        <blockquote>{{ $text }}</blockquote>
                        <figcaption><strong>{{ $name }}</strong><span>{{ $city }}</span></figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>

    @php
        $faqs = [
            ['هزینه و زمان ارسال چقدر است؟', 'ارسال به سراسر کشور ۲ تا ۴ روز کاری طول می‌کشد و هزینه‌ی آن ۴۹٬۰۰۰ تومان است؛ برای سفارش‌های بالای ۵۰۰٬۰۰۰ تومان ارسال کاملاً رایگان است.'],
            ['شرایط بازگشت کالا چیست؟', 'تا ۷ روز بعد از تحویل، بدون قید و شرط می‌توانید کالا را برگردانید و مبلغ پرداختی به‌طور کامل به حسابتان برمی‌گردد.'],
            ['چه کدهای تخفیفی فعال است؟', 'کد NOVA10 برای ۱۰٪ تخفیف همه‌ی سفارش‌ها و کد WELCOME15 برای ۱۵٪ تخفیف خریدهای بالای ۲٬۰۰۰٬۰۰۰ تومان فعال است. گردونه‌ی شانس صفحه‌ی اصلی را هم هر روز می‌توانید بچرخانید.'],
            ['سفارشم را چطور پیگیری کنم؟', 'با کد سفارش و شماره موبایل در صفحه‌ی پیگیری سفارش می‌توانید وضعیت سفارش را مرحله‌به‌مرحله ببینید.'],
            ['پرداخت اقساطی دارید؟', 'بله؛ مبلغ هر کالا را می‌توانید در ۴ قسط بدون بهره پرداخت کنید. مبلغ هر قسط روی صفحه‌ی کالا نوشته شده است.'],
            ['کالاها ضمانت اصالت دارند؟', 'همه‌ی کالاها ضمانت اصالت و سلامت دارند و کالاهای برقی با گارانتی معتبر شرکتی ارسال می‌شوند.'],
        ];
    @endphp
    <section class="section container" id="faq">
        <div class="section-head reveal">
            <div>
                <span class="eyebrow">پرسش‌های متداول</span>
                <h2>سؤال‌هایی که زیاد از ما می‌پرسن</h2>
            </div>
        </div>
        <div class="faq-list">
            @foreach ($faqs as [$question, $answer])
                <details class="faq-item reveal">
                    <summary>{{ $question }}</summary>
                    <p>{{ $answer }}</p>
                </details>
            @endforeach
        </div>
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => collect($faqs)->map(fn ($faq) => [
                    '@type' => 'Question',
                    'name' => $faq[0],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq[1]],
                ])->all(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
    </section>

    <section class="container">
        <div class="newsletter reveal">
            <div>
                <h2>از تخفیف‌ها جا نمونی!</h2>
                <p>عضو خبرنامه‌ی نوا شاپ شو و اولین نفری باش که از جشنواره‌ها باخبر می‌شه.</p>
            </div>
            <form class="newsletter-form" action="{{ route('shop.index') }}" method="get">
                <input type="email" name="newsletter_email" placeholder="نشانی ایمیل شما" aria-label="نشانی ایمیل" required>
                <button class="btn btn-primary" type="submit">عضویت</button>
            </form>
        </div>
    </section>
@endsection
