@extends('layouts.app')

@section('title', 'املاک | آریا استیت')

@section('content')
<section class="page-hero">
    <div class="container">
        <span class="section-eyebrow">فهرست املاک</span>
        <h1>خانه بعدی شما اینجاست</h1>
        <p>{{ \App\Support\Fa::number($properties->total()) }} ملک منتخب در تبریز و تهران</p>
    </div>
</section>

<section class="section section-tight">
    <div class="container">
        <form class="filters reveal" method="GET" action="{{ route('properties.index') }}">
            <span class="search-field">
                <input type="text" name="q" id="propertySearch" value="{{ request('q') }}" placeholder="جستجو در محله، شهر یا عنوان…">
                <button type="button" class="voice-btn" id="voiceSearchBtn" hidden
                        aria-label="جستجوی صوتی" title="جستجوی صوتی">🎙</button>
            </span>
            <select name="transaction" aria-label="نوع معامله">
                <option value="">خرید و اجاره</option>
                <option value="sale" @selected(request('transaction') === 'sale')>خرید</option>
                <option value="rent" @selected(request('transaction') === 'rent')>رهن و اجاره</option>
            </select>
            <select name="type" aria-label="نوع ملک">
                <option value="">همه نوع‌ها</option>
                @foreach (\App\Models\Property::TYPES as $value => $label)
                    <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="min_rooms" aria-label="حداقل اتاق خواب">
                <option value="">اتاق خواب</option>
                @for ($i = 1; $i <= 5; $i++)
                    <option value="{{ $i }}" @selected((string) request('min_rooms') === (string) $i)>{{ \App\Support\Fa::digits($i) }} خواب به بالا</option>
                @endfor
            </select>
            <select name="min_area" aria-label="حداقل متراژ">
                <option value="">حداقل متراژ</option>
                @foreach ([50, 80, 100, 150, 200, 300] as $area)
                    <option value="{{ $area }}" @selected((string) request('min_area') === (string) $area)>از {{ \App\Support\Fa::number($area) }} متر</option>
                @endforeach
            </select>
            <select name="max_area" aria-label="حداکثر متراژ">
                <option value="">حداکثر متراژ</option>
                @foreach ([80, 100, 150, 200, 300, 500] as $area)
                    <option value="{{ $area }}" @selected((string) request('max_area') === (string) $area)>تا {{ \App\Support\Fa::number($area) }} متر</option>
                @endforeach
            </select>
            <select name="min_price" aria-label="حداقل قیمت">
                <option value="">حداقل قیمت</option>
                @foreach ([1000000000 => '۱ میلیارد', 3000000000 => '۳ میلیارد', 5000000000 => '۵ میلیارد', 10000000000 => '۱۰ میلیارد', 20000000000 => '۲۰ میلیارد'] as $value => $label)
                    <option value="{{ $value }}" @selected((string) request('min_price') === (string) $value)>از {{ $label }} تومان</option>
                @endforeach
            </select>
            <select name="max_price" aria-label="حداکثر بودجه">
                <option value="">حداکثر بودجه</option>
                @foreach ([5000000000 => '۵ میلیارد', 10000000000 => '۱۰ میلیارد', 20000000000 => '۲۰ میلیارد', 50000000000 => '۵۰ میلیارد'] as $value => $label)
                    <option value="{{ $value }}" @selected((string) request('max_price') === (string) $value)>تا {{ $label }} تومان</option>
                @endforeach
            </select>
            <select name="sort" aria-label="مرتب‌سازی">
                <option value="newest" @selected(request('sort', 'newest') === 'newest')>جدیدترین</option>
                <option value="cheapest" @selected(request('sort') === 'cheapest')>ارزان‌ترین</option>
                <option value="expensive" @selected(request('sort') === 'expensive')>گران‌ترین</option>
                <option value="largest" @selected(request('sort') === 'largest')>بزرگ‌ترین متراژ</option>
            </select>
            <button type="submit" class="btn btn-gold">اعمال فیلتر</button>
            @if (request()->hasAny(['q', 'transaction', 'type', 'min_rooms', 'min_area', 'max_area', 'min_price', 'max_price', 'sort']))
                <a href="{{ route('properties.index') }}" class="btn btn-ghost">حذف فیلترها</a>
            @endif
        </form>

        @if ($properties->isEmpty())
            <div class="empty-state reveal">
                <h2>ملکی با این مشخصات پیدا نشد</h2>
                <p>فیلترها را بازتر کنید یا با مشاوران ما صحبت کنید؛ شاید فایل مناسب شما هنوز منتشر نشده باشد.</p>
                <a href="{{ route('contact') }}" class="btn btn-gold">صحبت با مشاور</a>
            </div>
        @else
            <div class="property-grid">
                @foreach ($properties as $property)
                    @include('partials.property-card', ['property' => $property])
                @endforeach
            </div>

            <nav class="pagination" aria-label="صفحه‌بندی">
                @if ($properties->onFirstPage())
                    <span class="page-link disabled">قبلی</span>
                @else
                    <a class="page-link" href="{{ $properties->previousPageUrl() }}">قبلی</a>
                @endif

                @foreach ($properties->getUrlRange(1, $properties->lastPage()) as $page => $url)
                    @if ($page === $properties->currentPage())
                        <span class="page-link current">{{ \App\Support\Fa::digits($page) }}</span>
                    @else
                        <a class="page-link" href="{{ $url }}">{{ \App\Support\Fa::digits($page) }}</a>
                    @endif
                @endforeach

                @if ($properties->hasMorePages())
                    <a class="page-link" href="{{ $properties->nextPageUrl() }}">بعدی</a>
                @else
                    <span class="page-link disabled">بعدی</span>
                @endif
            </nav>
        @endif
    </div>
</section>
@endsection
