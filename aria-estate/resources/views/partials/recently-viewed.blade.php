@if (($recentlyViewed ?? collect())->isNotEmpty())
    <div class="recently-viewed">
        <div class="section-head reveal">
            <span class="section-eyebrow">ادامه‌ی جستجو</span>
            <h2>اخیراً دیده‌اید</h2>
        </div>
        <div class="property-grid">
            @foreach ($recentlyViewed as $item)
                @include('partials.property-card', ['property' => $item])
            @endforeach
        </div>
    </div>
@endif
