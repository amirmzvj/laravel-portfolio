@extends('layouts.app')

@section('title', 'فروشگاه')

@section('content')
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">فروشگاه نوا شاپ</span>
            <h1>همه‌ی کالاها</h1>
            <p>{{ \App\Support\Fa::digits($products->total()) }} کالا پیدا شد؛ فیلتر کن و بهترین رو انتخاب کن.</p>
        </div>
    </section>

    <section class="section container shop-layout">
        <aside class="filters reveal">
            <h2>فیلترها</h2>
            <form action="{{ route('shop.index') }}" method="get">
                <label class="field search-field">
                    <span>جستجو</span>
                    <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="نام کالا…"
                           data-suggest="{{ route('search.suggest') }}" autocomplete="off">
                    <span class="search-suggestions" hidden></span>
                </label>

                <fieldset class="field">
                    <legend>محدوده‌ی قیمت (تومان)</legend>
                    <div class="price-range">
                        <input type="number" name="min_price" min="0" step="10000"
                               value="{{ $filters['min_price'] !== null ? (int) $filters['min_price'] : '' }}"
                               placeholder="حداقل" aria-label="حداقل قیمت">
                        <span>تا</span>
                        <input type="number" name="max_price" min="0" step="10000"
                               value="{{ $filters['max_price'] !== null ? (int) $filters['max_price'] : '' }}"
                               placeholder="حداکثر" aria-label="حداکثر قیمت">
                    </div>
                </fieldset>

                <label class="field">
                    <span>حداقل امتیاز</span>
                    <select name="min_rating">
                        <option value="" @selected($filters['min_rating'] === null)>همه‌ی امتیازها</option>
                        <option value="4" @selected($filters['min_rating'] == 4)>۴ ستاره و بالاتر</option>
                        <option value="4.5" @selected($filters['min_rating'] == 4.5)>۴٫۵ ستاره و بالاتر</option>
                        <option value="4.8" @selected($filters['min_rating'] == 4.8)>۴٫۸ ستاره و بالاتر</option>
                    </select>
                </label>

                <fieldset class="field">
                    <legend>دسته‌بندی</legend>
                    <label class="radio-row">
                        <input type="radio" name="category" value="" @checked($filters['category'] === '')>
                        همه‌ی دسته‌ها
                    </label>
                    @foreach ($categories as $category)
                        <label class="radio-row">
                            <input type="radio" name="category" value="{{ $category->slug }}"
                                   @checked($filters['category'] === $category->slug)>
                            {{ $category->name }}
                            <small>({{ \App\Support\Fa::digits($category->products_count) }})</small>
                        </label>
                    @endforeach
                </fieldset>

                <label class="field">
                    <span>مرتب‌سازی</span>
                    <select name="sort">
                        <option value="newest" @selected($filters['sort'] === 'newest')>جدیدترین</option>
                        <option value="cheapest" @selected($filters['sort'] === 'cheapest')>ارزان‌ترین</option>
                        <option value="expensive" @selected($filters['sort'] === 'expensive')>گران‌ترین</option>
                        <option value="best-selling" @selected($filters['sort'] === 'best-selling')>پرفروش‌ترین</option>
                    </select>
                </label>

                <label class="check-row">
                    <input type="checkbox" name="only_discount" value="1" @checked($filters['only_discount'])>
                    فقط کالاهای تخفیف‌دار
                </label>

                <button class="btn btn-primary btn-block" type="submit">اعمال فیلتر</button>
                <a class="btn btn-ghost btn-block" href="{{ route('shop.index') }}">حذف فیلترها</a>
            </form>
        </aside>

        <div>
            @if ($products->isEmpty())
                <div class="empty-state reveal">
                    <h2>کالایی پیدا نشد</h2>
                    <p>فیلترها رو کمتر کن یا عبارت دیگه‌ای رو جستجو کن.</p>
                    <a class="btn btn-primary" href="{{ route('shop.index') }}">مشاهده‌ی همه‌ی کالاها</a>
                </div>
            @else
                <div class="shop-toolbar">
                    <span class="shop-toolbar-count">{{ \App\Support\Fa::digits($products->total()) }} کالا</span>
                    <div class="view-toggle" role="group" aria-label="نحوه‌ی نمایش کالاها">
                        <button type="button" data-view-mode="grid" aria-pressed="true" aria-label="نمایش شبکه‌ای">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                            شبکه‌ای
                        </button>
                        <button type="button" data-view-mode="list" aria-pressed="false" aria-label="نمایش فهرستی">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/></svg>
                            فهرستی
                        </button>
                    </div>
                </div>
                <script>
                    if (localStorage.getItem('nova-shop-view') === 'list') {
                        document.write('<style>#shopGrid{grid-template-columns:1fr}</style>');
                    }
                </script>
                <div class="product-grid product-grid-3" id="shopGrid">
                    @foreach ($products as $product)
                        @include('partials.product-card', ['product' => $product])
                    @endforeach
                </div>
                <div class="pagination-wrap">{{ $products->links() }}</div>
            @endif
        </div>
    </section>
@endsection
