@extends('layouts.app')

@section('title', $product->name)
@section('description', $product->description)
@section('og_type', 'product')

@push('head')
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => $product->description,
            'image' => url($product->image),
            'category' => $product->category->name,
            'offers' => [
                '@type' => 'Offer',
                'priceCurrency' => 'IRR',
                'price' => $product->price * 10,
                'availability' => $product->stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'url' => route('products.show', $product),
            ],
            'aggregateRating' => [
                '@type' => 'AggregateRating',
                'ratingValue' => $product->reviews_average ?? $product->rating,
                'reviewCount' => max(1, (int) ($product->reviews_count ?? 0)),
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
@endpush

@section('content')
    <section class="section container">
        <nav class="breadcrumb" aria-label="مسیر صفحه">
            <a href="{{ route('home') }}">خانه</a> /
            <a href="{{ route('shop.index') }}">فروشگاه</a> /
            <a href="{{ route('shop.index', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a> /
            <span>{{ $product->name }}</span>
        </nav>

        <div class="product-detail">
            <div class="detail-media reveal">
                <img src="{{ $product->image }}" alt="{{ $product->name }}">
                @if ($product->discount_percent)
                    <span class="discount-badge">{{ \App\Support\Fa::digits($product->discount_percent) }}٪ تخفیف</span>
                @endif
            </div>

            <div class="detail-info reveal">
                <span class="product-category">{{ $product->category->name }}</span>
                <h1>{{ $product->name }}</h1>
                <div class="product-meta">
                    <span class="rating">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.9 6.3 6.9.8-5.1 4.7 1.4 6.8L12 17.3 5.9 20.6l1.4-6.8L2.2 9.1l6.9-.8z"/></svg>
                        @if ($product->reviews_average !== null)
                            {{ \App\Support\Fa::rating($product->reviews_average) }} از ۵
                            ({{ \App\Support\Fa::digits($product->reviews_count) }} نظر مشتری)
                        @else
                            {{ \App\Support\Fa::rating($product->rating) }} از ۵
                        @endif
                    </span>
                    <span>{{ \App\Support\Fa::digits(number_format($product->sales_count)) }} فروش موفق</span>
                </div>

                <p class="detail-desc">{{ $product->description }}</p>

                <ul class="detail-perks">
                    <li>ضمانت اصالت و سلامت کالا</li>
                    <li>ارسال سریع به سراسر کشور</li>
                    <li>هفت روز مهلت بازگشت بدون قید و شرط</li>
                </ul>

                <div class="detail-price">
                    @if ($product->old_price)
                        <del>{{ \App\Support\Fa::money($product->old_price) }}</del>
                    @endif
                    <strong>{{ \App\Support\Fa::money($product->price) }}</strong>
                </div>

                <div class="delivery-box">
                    <div class="delivery-row">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 18H3c-.6 0-1-.4-1-1V7c0-.6.4-1 1-1h10c.6 0 1 .4 1 1v11M14 9h4l4 4v4c0 .6-.4 1-1 1h-2"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg>
                        <span>
                            تحویل تقریبی:
                            <strong>{{ \App\Support\Fa::jalaliDate($deliveryFrom, true) }}</strong>
                            تا
                            <strong>{{ \App\Support\Fa::jalaliDate($deliveryTo, true) }}</strong>
                            @if ($product->price >= 500000)
                                — <span class="free-shipping-note">ارسال این کالا رایگان است</span>
                            @endif
                        </span>
                    </div>
                    <div class="delivery-row">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                        <span>
                            خرید اقساطی:
                            <strong>{{ \App\Support\Fa::digits(4) }} قسط بدون بهره</strong>
                            — هر قسط {{ \App\Support\Fa::money($installment) }}
                        </span>
                    </div>
                </div>

                @if ($product->stock > 0)
                    @if ($product->stock <= 10)
                        <div class="stock-urgency" role="status">
                            <strong>فقط {{ \App\Support\Fa::digits($product->stock) }} عدد باقی مانده!</strong>
                            <span>{{ \App\Support\Fa::digits($product->sold_percent) }}٪ از موجودی این کالا فروخته شده؛ اگه دوستش داری زودتر سفارش بده.</span>
                            <div class="stock-progress" aria-hidden="true">
                                <div class="stock-progress-bar" style="width: {{ $product->sold_percent }}%"></div>
                            </div>
                        </div>
                    @else
                        <p class="stock-ok">موجود در انبار</p>
                    @endif
                    <div class="detail-actions">
                        <form class="add-to-cart-form" action="{{ route('cart.add', $product) }}" method="post">
                            @csrf
                            <div class="qty-stepper" data-stepper>
                                <button type="button" data-step="-1" aria-label="کم کردن تعداد">−</button>
                                <input type="number" name="quantity" value="1" min="1" max="{{ $product->stock }}" aria-label="تعداد">
                                <button type="button" data-step="1" aria-label="زیاد کردن تعداد">+</button>
                            </div>
                            <button class="btn btn-primary btn-lg" type="submit">افزودن به سبد خرید</button>
                        </form>
                        <form action="{{ route('wishlist.toggle', $product) }}" method="post">
                            @csrf
                            <button class="btn btn-ghost btn-lg" type="submit">
                                {{ in_array($product->id, session('wishlist', []), true) ? 'حذف از علاقه‌مندی‌ها' : 'افزودن به علاقه‌مندی‌ها' }}
                            </button>
                        </form>
                    </div>
                @else
                    <p class="stock-out">این کالا فعلاً ناموجود است.</p>
                @endif
            </div>
        </div>
    </section>

    <section class="section container" id="reviews">
        <div class="section-head reveal">
            <div>
                <span class="eyebrow">نظرات مشتری‌ها</span>
                <h2>نظر خریداران این کالا</h2>
            </div>
            @if ($product->reviews_average !== null)
                <div class="reviews-average">
                    <strong>{{ \App\Support\Fa::rating($product->reviews_average) }}</strong>
                    <span>از ۵ — بر اساس {{ \App\Support\Fa::digits($product->reviews_count) }} نظر</span>
                </div>
            @endif
        </div>

        @if ($product->reviews->isNotEmpty())
            <div class="rating-distribution reveal" aria-label="توزیع امتیازهای مشتری‌ها">
                @foreach ($ratingDistribution as $stars => $count)
                    @php $percent = $product->reviews->count() ? round($count / $product->reviews->count() * 100) : 0; @endphp
                    <div class="rating-bar-row">
                        <span class="rating-bar-label">{{ \App\Support\Fa::digits($stars) }} ستاره</span>
                        <div class="rating-bar" role="img"
                             aria-label="{{ \App\Support\Fa::digits($percent) }} درصد از نظرها {{ \App\Support\Fa::digits($stars) }} ستاره">
                            <div class="rating-bar-fill" style="width: {{ $percent }}%"></div>
                        </div>
                        <span class="rating-bar-count">{{ \App\Support\Fa::digits($count) }} نظر ({{ \App\Support\Fa::digits($percent) }}٪)</span>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="reviews-layout">
            <div class="reviews-list">
                @forelse ($product->reviews as $review)
                    <article class="review-card reveal">
                        <div class="review-head">
                            <span class="review-avatar" aria-hidden="true">{{ mb_substr($review->name, 0, 1) }}</span>
                            <div>
                                <strong>{{ $review->name }}</strong>
                                <small>{{ \App\Support\Fa::jalaliDate($review->created_at) }}</small>
                            </div>
                            <span class="review-stars" aria-label="امتیاز {{ \App\Support\Fa::digits($review->rating) }} از ۵">
                                @for ($i = 1; $i <= 5; $i++)<span @class(['star', 'filled' => $i <= $review->rating])>★</span>@endfor
                            </span>
                        </div>
                        <p>{{ $review->body }}</p>
                    </article>
                @empty
                    <div class="empty-state reveal">
                        <h2>هنوز نظری ثبت نشده</h2>
                        <p>اولین نفری باش که تجربه‌ات از این کالا رو با بقیه به اشتراک می‌ذاری.</p>
                    </div>
                @endforelse
            </div>

            <form class="review-form reveal" action="{{ route('products.reviews.store', $product) }}" method="post" novalidate>
                @csrf
                <h3>ثبت نظر شما</h3>
                <label class="field">
                    <span>نام شما</span>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="مثلاً سارا محمدی" required>
                    @error('name') <small class="field-error">{{ $message }}</small> @enderror
                </label>
                <fieldset class="field">
                    <legend>امتیاز شما</legend>
                    <div class="star-input" role="radiogroup" aria-label="امتیاز از ۱ تا ۵ ستاره">
                        @for ($i = 5; $i >= 1; $i--)
                            <input type="radio" id="rating-{{ $i }}" name="rating" value="{{ $i }}"
                                   @checked((int) old('rating', 5) === $i)>
                            <label for="rating-{{ $i }}" aria-label="{{ \App\Support\Fa::digits($i) }} ستاره">★</label>
                        @endfor
                    </div>
                    @error('rating') <small class="field-error">{{ $message }}</small> @enderror
                </fieldset>
                <label class="field">
                    <span>متن نظر</span>
                    <textarea name="body" rows="4" placeholder="تجربه‌ات از این کالا رو بنویس…" required>{{ old('body') }}</textarea>
                    @error('body') <small class="field-error">{{ $message }}</small> @enderror
                </label>
                <button class="btn btn-primary btn-block" type="submit">ثبت نظر</button>
            </form>
        </div>
    </section>

    @include('partials.recently-viewed')

    @if ($bundle->isNotEmpty())
        <section class="section container">
            <div class="section-head reveal">
                <div>
                    <span class="eyebrow">پیشنهاد همراه خرید</span>
                    <h2>خریداران این کالا این‌ها را هم خریده‌اند</h2>
                </div>
            </div>
            <div class="product-grid">
                @foreach ($bundle as $bundleProduct)
                    @include('partials.product-card', ['product' => $bundleProduct])
                @endforeach
            </div>
        </section>
    @endif

    @if ($related->isNotEmpty())
        <section class="section section-alt">
            <div class="container">
                <div class="section-head reveal">
                    <div>
                        <span class="eyebrow">شاید بپسندی</span>
                        <h2>کالاهای مرتبط</h2>
                    </div>
                </div>
                <div class="product-grid">
                    @foreach ($related as $relatedProduct)
                        @include('partials.product-card', ['product' => $relatedProduct])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
