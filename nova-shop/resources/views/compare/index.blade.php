@extends('layouts.app')

@section('title', 'مقایسه‌ی کالاها')

@section('content')
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">مقایسه‌ی کالاها</span>
            <h1>کدوم بهتره؟</h1>
            <p>حداکثر {{ \App\Support\Fa::digits(\App\Support\Compare::MAX) }} کالا رو کنار هم بذار و بهترین انتخاب رو بکن.</p>
        </div>
    </section>

    <section class="section container">
        @if ($products->isEmpty())
            <div class="empty-state reveal">
                <h2>هنوز کالایی برای مقایسه انتخاب نکردی</h2>
                <p>از فروشگاه روی دکمه‌ی «مقایسه»ی هر کالا بزن تا اینجا کنار هم ببینیشون.</p>
                <a class="btn btn-primary" href="{{ route('shop.index') }}">رفتن به فروشگاه</a>
            </div>
        @else
            @php
                $bestPrice = $products->min('price');
                $bestRating = $products->max('rating');
                $bestDiscount = $products->max(fn ($p) => $p->discount_percent ?? 0);
                $rows = [
                    ['label' => 'قیمت', 'value' => fn ($p) => \App\Support\Fa::money($p->price), 'best' => fn ($p) => $p->price === $bestPrice],
                    ['label' => 'قیمت قبل از تخفیف', 'value' => fn ($p) => $p->old_price ? \App\Support\Fa::money($p->old_price) : '—', 'best' => fn ($p) => false],
                    ['label' => 'درصد تخفیف', 'value' => fn ($p) => $p->discount_percent ? \App\Support\Fa::digits($p->discount_percent) . '٪' : 'بدون تخفیف', 'best' => fn ($p) => ($p->discount_percent ?? 0) === $bestDiscount && $bestDiscount > 0],
                    ['label' => 'امتیاز', 'value' => fn ($p) => \App\Support\Fa::rating($p->rating) . ' از ۵', 'best' => fn ($p) => (float) $p->rating === (float) $bestRating],
                    ['label' => 'موجودی انبار', 'value' => fn ($p) => $p->stock > 0 ? \App\Support\Fa::digits($p->stock) . ' عدد' : 'ناموجود', 'best' => fn ($p) => false],
                    ['label' => 'دسته‌بندی', 'value' => fn ($p) => $p->category->name, 'best' => fn ($p) => false],
                    ['label' => 'تعداد فروش', 'value' => fn ($p) => \App\Support\Fa::digits(number_format($p->sales_count)), 'best' => fn ($p) => false],
                ];
            @endphp
            <div class="compare-table-wrap reveal">
                <table class="compare-table">
                    <thead>
                        <tr>
                            <th scope="col">ویژگی</th>
                            @foreach ($products as $product)
                                <th scope="col">
                                    <a href="{{ route('products.show', $product) }}">
                                        <img src="{{ $product->image }}" alt="{{ $product->name }}">
                                        <span>{{ $product->name }}</span>
                                    </a>
                                    <form action="{{ route('compare.remove', $product) }}" method="post">
                                        @csrf
                                        <button type="submit" class="compare-remove">حذف از مقایسه</button>
                                    </form>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <th scope="row">{{ $row['label'] }}</th>
                                @foreach ($products as $product)
                                    <td @class(['is-best' => $products->count() > 1 && $row['best']($product)])>
                                        {{ $row['value']($product) }}
                                        @if ($products->count() > 1 && $row['best']($product))
                                            <span class="best-badge">بهترین</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr>
                            <th scope="row">خرید</th>
                            @foreach ($products as $product)
                                <td>
                                    <form class="add-to-cart-form" action="{{ route('cart.add', $product) }}" method="post">
                                        @csrf
                                        <button type="submit" class="btn btn-primary" @disabled($product->stock <= 0)>
                                            {{ $product->stock > 0 ? 'افزودن به سبد' : 'ناموجود' }}
                                        </button>
                                    </form>
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="compare-page-actions">
                <a class="btn btn-ghost" href="{{ route('shop.index') }}">افزودن کالای دیگر</a>
                <form action="{{ route('compare.clear') }}" method="post">
                    @csrf
                    <button type="submit" class="btn btn-ghost">پاک کردن همه</button>
                </form>
            </div>
        @endif
    </section>
@endsection
