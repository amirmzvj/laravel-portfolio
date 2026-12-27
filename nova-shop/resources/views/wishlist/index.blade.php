@extends('layouts.app')

@section('title', 'علاقه‌مندی‌ها')

@section('content')
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">علاقه‌مندی‌ها</span>
            <h1>کالاهای مورد علاقه‌ی شما</h1>
        </div>
    </section>

    <section class="section container">
        @if ($products->isEmpty())
            <div class="empty-state reveal">
                <h2>هنوز کالایی رو نشان نکردی</h2>
                <p>با دکمه‌ی قلب روی هر کالا، اون رو به علاقه‌مندی‌هات اضافه کن.</p>
                <a class="btn btn-primary btn-lg" href="{{ route('shop.index') }}">رفتن به فروشگاه</a>
            </div>
        @else
            <div class="product-grid">
                @foreach ($products as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
        @endif
    </section>
@endsection
