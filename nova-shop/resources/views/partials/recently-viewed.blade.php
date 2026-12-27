@if ($recentlyViewed->isNotEmpty())
    <section class="section container">
        <div class="section-head reveal">
            <div>
                <span class="eyebrow">اخیراً دیده‌شده</span>
                <h2>کالاهایی که تازه دیدی</h2>
            </div>
        </div>
        <div class="product-grid">
            @foreach ($recentlyViewed as $recentProduct)
                @include('partials.product-card', ['product' => $recentProduct])
            @endforeach
        </div>
    </section>
@endif
