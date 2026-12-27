<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="نوا شاپ — فروشگاه اینترنتی کالای دیجیتال، مد، زیبایی و سبک زندگی با ارسال سریع و ضمانت اصالت کالا.">
    <title>@yield('title', 'نوا شاپ') | نوا شاپ</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="scroll-progress" id="scrollProgress" aria-hidden="true"></div>
    @include('partials.header')

    <main>
        @yield('content')
    </main>

    @include('partials.footer')

    @if (session('success'))
        <div class="toast toast-success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="toast toast-error" role="alert">{{ session('error') }}</div>
    @endif

    @include('partials.compare-bar')
    @include('partials.quick-view')
    @include('partials.support-chat')

    <button class="back-to-top" id="backToTop" type="button" aria-label="بازگشت به بالای صفحه">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5m-7 7 7-7 7 7"/></svg>
    </button>

    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
