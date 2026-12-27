<!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'آریا استیت | املاک لوکس تبریز و تهران')</title>
    <meta name="description" content="@yield('description', 'آریا استیت؛ خرید، فروش و اجاره املاک لوکس در تبریز و تهران با مشاوران متخصص.')">
    <script>
        // Apply the saved theme before first paint to avoid a flash.
        try {
            var savedTheme = localStorage.getItem('aria-theme');
            if (savedTheme === 'dark' || savedTheme === 'light') {
                document.documentElement.setAttribute('data-theme', savedTheme);
            }
        } catch (e) { /* localStorage unavailable: keep the light theme */ }
    </script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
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

    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
