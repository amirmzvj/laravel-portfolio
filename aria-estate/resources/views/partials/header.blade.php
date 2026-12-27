<header class="site-header" id="siteHeader">
    <div class="container header-inner">
        <a href="{{ route('home') }}" class="brand">
            <span class="brand-mark">آ</span>
            <span class="brand-text"><span>آریا <strong>استیت</strong></span><small>ARIA ESTATE</small></span>
        </a>

        <button class="menu-toggle" id="menuToggle" aria-label="باز کردن منو" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <nav class="main-nav" id="mainNav">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">خانه</a>
            <a href="{{ route('properties.index') }}" class="{{ request()->routeIs('properties.*') ? 'active' : '' }}">املاک</a>
            <a href="{{ route('estimate') }}" class="{{ request()->routeIs('estimate') ? 'active' : '' }}">برآورد قیمت</a>
            <a href="{{ route('agents.index') }}" class="{{ request()->routeIs('agents.*') ? 'active' : '' }}">مشاوران</a>
            <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'active' : '' }}">درباره ما</a>
            <a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'active' : '' }}">تماس</a>
        </nav>

        <div class="header-actions">
            <button type="button" class="header-icon-btn theme-toggle" id="themeToggle"
                    aria-label="تغییر حالت روشن و تیره" title="حالت روشن / تیره">
                <span class="header-icon" id="themeToggleIcon">☾</span>
            </button>
            <a href="{{ route('favorites.index') }}" class="header-icon-btn {{ request()->routeIs('favorites.*') ? 'active' : '' }}" aria-label="علاقه‌مندی‌ها" title="علاقه‌مندی‌ها">
                <span class="header-icon">♥</span>
                @if (count(\App\Support\Selection::favoriteIds()))
                    <span class="header-count">{{ \App\Support\Fa::digits(count(\App\Support\Selection::favoriteIds())) }}</span>
                @endif
            </a>
            <a href="{{ route('compare.index') }}" class="header-icon-btn {{ request()->routeIs('compare.*') ? 'active' : '' }}" aria-label="مقایسه ملک‌ها" title="مقایسه ملک‌ها">
                <span class="header-icon">⚖</span>
                @if (count(\App\Support\Selection::compareIds()))
                    <span class="header-count">{{ \App\Support\Fa::digits(count(\App\Support\Selection::compareIds())) }}</span>
                @endif
            </a>
        </div>

        <a href="tel:+984133333333" class="header-phone">
            <span class="header-phone-label">مشاوره رایگان</span>
            <span class="header-phone-number" dir="ltr">۰۴۱ - ۳۳۳۳ ۳۳۳۳</span>
        </a>
    </div>
</header>
