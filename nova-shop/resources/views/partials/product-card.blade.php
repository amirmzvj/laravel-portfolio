@php
    $inWishlist = in_array($product->id, session('wishlist', []), true);
    $inCompare = \App\Support\Compare::contains($product->id);
@endphp
<article class="product-card reveal">
    <a class="product-media" href="{{ route('products.show', $product) }}">
        <img src="{{ $product->image }}" alt="{{ $product->name }}" loading="lazy">
        @if ($product->discount_percent)
            <span class="discount-badge">{{ \App\Support\Fa::digits($product->discount_percent) }}٪ تخفیف</span>
        @endif
        @if ($product->stock <= 0)
            <span class="stock-badge">ناموجود</span>
        @endif
    </a>

    <form class="wishlist-form" action="{{ route('wishlist.toggle', $product) }}" method="post">
        @csrf
        <button type="submit" @class(['wishlist-btn', 'active' => $inWishlist])
                aria-label="{{ $inWishlist ? 'حذف از علاقه‌مندی‌ها' : 'افزودن به علاقه‌مندی‌ها' }}">
            <svg viewBox="0 0 24 24" fill="{{ $inWishlist ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3.4 1-4.5 2.5C10.9 4 9.3 3 7.5 3A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/></svg>
        </button>
    </form>

    <div class="product-body">
        <span class="product-category">{{ $product->category->name }}</span>
        <h3><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></h3>
        <div class="product-meta">
            <span class="rating">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.9 6.3 6.9.8-5.1 4.7 1.4 6.8L12 17.3 5.9 20.6l1.4-6.8L2.2 9.1l6.9-.8z"/></svg>
                {{ \App\Support\Fa::rating($product->rating) }}
            </span>
            <span>{{ \App\Support\Fa::digits(number_format($product->sales_count)) }} فروش</span>
        </div>
        @if (!empty($showStockProgress))
            <div class="stock-progress" aria-label="{{ \App\Support\Fa::digits($product->sold_percent) }} درصد فروخته شده">
                <div class="stock-progress-bar" style="width: {{ $product->sold_percent }}%"></div>
            </div>
            <small class="stock-progress-label">
                {{ \App\Support\Fa::digits($product->sold_percent) }}٪ فروخته شده
                @if ($product->stock <= 10 && $product->stock > 0)
                    — فقط {{ \App\Support\Fa::digits($product->stock) }} عدد مانده
                @endif
            </small>
        @endif
        <div class="product-price">
            @if ($product->old_price)
                <del>{{ \App\Support\Fa::money($product->old_price) }}</del>
            @endif
            <strong>{{ \App\Support\Fa::money($product->price) }}</strong>
        </div>
        <form class="add-to-cart-form" action="{{ route('cart.add', $product) }}" method="post">
            @csrf
            <button type="submit" class="btn btn-primary btn-block" @disabled($product->stock <= 0)>
                {{ $product->stock > 0 ? 'افزودن به سبد خرید' : 'ناموجود' }}
            </button>
        </form>
        <div class="card-actions">
            <button type="button" class="card-action-btn" data-quick-view="{{ route('products.quick-view', $product) }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                مشاهده‌ی سریع
            </button>
            <form action="{{ route('compare.toggle', $product) }}" method="post">
                @csrf
                <button type="submit" @class(['card-action-btn', 'active' => $inCompare])
                        aria-pressed="{{ $inCompare ? 'true' : 'false' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M8 3v18M16 3v18M3 8h5M3 16h5M16 8h5M16 16h5"/></svg>
                    {{ $inCompare ? 'در مقایسه' : 'مقایسه' }}
                </button>
            </form>
        </div>
    </div>
</article>
