@php $cartCount = \App\Support\Cart::count(); @endphp
<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="{{ route('home') }}">
            <span class="logo-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l2.4 7.2L22 12l-7.6 2.8L12 22l-2.4-7.2L2 12l7.6-2.8z"/></svg>
            </span>
            نوا<span>شاپ</span>
        </a>

        <nav class="main-nav" id="mainNav" aria-label="ناوبری اصلی">
            <a href="{{ route('home') }}" @class(['active' => request()->routeIs('home')])>خانه</a>
            <a href="{{ route('shop.index') }}" @class(['active' => request()->routeIs('shop.*', 'products.*')])>فروشگاه</a>
            <a href="{{ route('shop.index', ['only_discount' => 1]) }}">پیشنهادهای شگفت‌انگیز</a>
            <a href="{{ route('wishlist.index') }}" @class(['active' => request()->routeIs('wishlist.*')])>علاقه‌مندی‌ها</a>
            <a href="{{ route('orders.track') }}" @class(['active' => request()->routeIs('orders.track*')])>پیگیری سفارش</a>
            <a href="{{ route('compare.index') }}" @class(['active' => request()->routeIs('compare.*')])>
                مقایسه
                @if (\App\Support\Compare::count() > 0)
                    <span class="nav-badge">{{ \App\Support\Fa::digits(\App\Support\Compare::count()) }}</span>
                @endif
            </a>
        </nav>

        <form class="header-search" action="{{ route('shop.index') }}" method="get" role="search">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="جستجوی کالا…" aria-label="جستجوی کالا"
                   data-suggest="{{ route('search.suggest') }}" autocomplete="off">
            <div class="search-suggestions" hidden></div>
            <button type="submit" aria-label="جستجو">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            </button>
        </form>

        <div class="header-actions">
            <a class="icon-btn" href="{{ route('wishlist.index') }}" aria-label="علاقه‌مندی‌ها">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3.4 1-4.5 2.5C10.9 4 9.3 3 7.5 3A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/></svg>
            </a>
            <a class="icon-btn cart-btn" href="{{ route('cart.index') }}" aria-label="سبد خرید">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
                @if ($cartCount > 0)
                    <span class="cart-badge">{{ \App\Support\Fa::digits($cartCount) }}</span>
                @endif
            </a>
            <button class="icon-btn menu-toggle" id="menuToggle" aria-label="باز کردن منو" aria-expanded="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>
</header>
