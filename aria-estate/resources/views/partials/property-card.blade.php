@php
    $isFavorite = \App\Support\Selection::isFavorite($property);
    $inCompare = \App\Support\Selection::inCompare($property);
@endphp
<article class="property-card reveal {{ $property->featured ? 'is-featured' : '' }}">
    <div class="property-media-wrap">
        <a href="{{ route('properties.show', $property) }}" class="property-media">
            <img src="{{ $property->image }}" alt="{{ $property->title }}" loading="lazy" class="fade-img">
            <span class="badge badge-{{ $property->transaction }}">{{ $property->transactionLabel() }}</span>
            @if ($property->featured)
                <span class="badge badge-featured">منتخب آریا</span>
            @endif
            <span class="property-price">{{ $property->priceLabel() }}
                @if ($property->rentLabel())
                    <small>{{ $property->rentLabel() }}</small>
                @endif
            </span>
        </a>
        <form method="POST" action="{{ route('favorites.toggle', $property) }}" class="fav-form">
            @csrf
            <button type="submit" class="fav-btn {{ $isFavorite ? 'active' : '' }}"
                    aria-label="{{ $isFavorite ? 'حذف از علاقه‌مندی‌ها' : 'افزودن به علاقه‌مندی‌ها' }}"
                    aria-pressed="{{ $isFavorite ? 'true' : 'false' }}"
                    title="{{ $isFavorite ? 'حذف از علاقه‌مندی‌ها' : 'افزودن به علاقه‌مندی‌ها' }}">{{ $isFavorite ? '♥' : '♡' }}</button>
        </form>
    </div>
    <div class="property-body">
        <div class="property-meta-top">
            <span>{{ $property->typeLabel() }}</span>
            <span class="dot"></span>
            <span>{{ $property->city }}، {{ $property->neighborhood }}</span>
        </div>
        <h3><a href="{{ route('properties.show', $property) }}">{{ $property->title }}</a></h3>
        <ul class="property-specs">
            <li><strong>{{ \App\Support\Fa::digits($property->rooms) }}</strong> خواب</li>
            <li><strong>{{ \App\Support\Fa::digits($property->bathrooms) }}</strong> حمام</li>
            <li><strong>{{ \App\Support\Fa::number($property->area) }}</strong> متر</li>
            @if ($property->floor)
                <li>طبقه <strong>{{ \App\Support\Fa::digits($property->floor) }}</strong></li>
            @endif
        </ul>
        @if ($signal = $property->neighborhoodPriceSignal())
            <span class="price-signal is-{{ $signal['tone'] }}"
                  title="میانگین هر متر {{ $signal['scope'] }}: {{ \App\Support\Fa::moneyShort($signal['avg_per_meter']) }}">
                {{ $signal['tone'] === 'below' ? '↓' : ($signal['tone'] === 'above' ? '↑' : '≈') }} {{ $signal['label'] }}
            </span>
        @endif
        <div class="property-card-footer">
            @if ($property->agent)
                <span class="agent-mini">
                    <img src="{{ $property->agent->avatar }}" alt="{{ $property->agent->name }}" loading="lazy">
                    {{ $property->agent->name }}
                </span>
            @endif
            <a href="{{ route('properties.show', $property) }}" class="card-link">مشاهده جزئیات ←</a>
        </div>
        <form method="POST" action="{{ route('compare.toggle', $property) }}" class="compare-form">
            @csrf
            <button type="submit" class="compare-btn {{ $inCompare ? 'active' : '' }}" aria-pressed="{{ $inCompare ? 'true' : 'false' }}">
                {{ $inCompare ? '✓ در فهرست مقایسه' : '⚖ افزودن به مقایسه' }}
            </button>
        </form>
    </div>
</article>
