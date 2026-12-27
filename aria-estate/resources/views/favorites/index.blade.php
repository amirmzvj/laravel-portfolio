@extends('layouts.app')

@section('title', 'علاقه‌مندی‌ها | آریا استیت')

@section('content')
<section class="page-hero">
    <div class="container">
        <span class="section-eyebrow">علاقه‌مندی‌ها</span>
        <h1>ملک‌های منتخب شما</h1>
        <p>ملک‌هایی که با قلب نشان کرده‌اید، اینجا کنار هم قرار می‌گیرند تا راحت‌تر تصمیم بگیرید.</p>
    </div>
</section>

<section class="section section-tight">
    <div class="container">
        @if ($properties->isEmpty())
            <div class="empty-state reveal">
                <div class="empty-icon">♡</div>
                <h2>هنوز ملکی را نشان نکرده‌اید</h2>
                <p>روی قلب هر ملک کلیک کنید تا به این فهرست اضافه شود و بعداً سریع پیدایش کنید.</p>
                <a href="{{ route('properties.index') }}" class="btn btn-gold">مشاهده املاک</a>
            </div>
        @else
            <div class="property-grid">
                @foreach ($properties as $property)
                    @include('partials.property-card', ['property' => $property])
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
