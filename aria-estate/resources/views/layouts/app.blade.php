<!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'آریا استیت | املاک لوکس تبریز و تهران')</title>
    <meta name="description" content="@yield('description', 'آریا استیت؛ خرید، فروش و اجاره املاک لوکس در تبریز و تهران با مشاوران متخصص.')">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="fa_IR">
    <meta property="og:site_name" content="آریا استیت">
    <meta property="og:title" content="@yield('title', 'آریا استیت | املاک لوکس تبریز و تهران')">
    <meta property="og:description" content="@yield('description', 'آریا استیت؛ خرید، فروش و اجاره املاک لوکس در تبریز و تهران با مشاوران متخصص.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('og_image', asset('images/photo-1613490493576-7fde63acd811.jpg'))">
    <meta name="twitter:card" content="summary_large_image">
    @php
        $orgJsonLd = json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'RealEstateAgent',
        'name' => 'آریا استیت',
        'url' => url('/'),
        'telephone' => '+98-41-33333333',
        'email' => 'info@ariaestate.ir',
        'address' => [
            '@type' => 'PostalAddress',
            'addressLocality' => 'تبریز',
            'streetAddress' => 'ولیعصر، خیابان پروین اعتصامی، ساختمان آریا، طبقه همکف',
            'addressCountry' => 'IR',
        ],
        'openingHours' => 'Sa-Th 09:00-21:00',
        'areaServed' => ['تبریز', 'تهران'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    @endphp
    <script type="application/ld+json">{!! $orgJsonLd !!}</script>
    @stack('head')
    <script>
        // Apply the saved theme before first paint to avoid a flash.
        try {
            var savedTheme = localStorage.getItem('aria-theme');
            if (savedTheme === 'dark' || savedTheme === 'light') {
                document.documentElement.setAttribute('data-theme', savedTheme);
            }
        } catch (e) { /* localStorage unavailable: keep the light theme */ }
    </script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=20270101ds">
</head>
<body>
    <div class="scroll-progress" id="scrollProgress" aria-hidden="true"></div>

    @include('partials.header')

    @if (session('notice'))
        <div class="toast" id="toast" role="status">{{ session('notice') }}</div>
    @endif

    <main>
        @yield('content')
    </main>

    @include('partials.footer')

    @include('partials.compare-bar')

    <button type="button" class="back-to-top" id="backToTop" aria-label="بازگشت به بالای صفحه">↑</button>

    @include('partials.support-chat')

    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
