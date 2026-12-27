@php $compareProducts = \App\Support\Compare::products(); @endphp
@if ($compareProducts->isNotEmpty())
    <div class="compare-bar" role="region" aria-label="نوار مقایسه‌ی کالاها">
        <strong class="compare-bar-title">مقایسه‌ی کالاها</strong>
        <div class="compare-bar-items">
            @foreach ($compareProducts as $compareProduct)
                <span class="compare-bar-item">
                    <img src="{{ $compareProduct->image }}" alt="{{ $compareProduct->name }}">
                    <span class="compare-bar-name">{{ $compareProduct->name }}</span>
                    <form action="{{ route('compare.remove', $compareProduct) }}" method="post">
                        @csrf
                        <button type="submit" aria-label="حذف {{ $compareProduct->name }} از مقایسه">×</button>
                    </form>
                </span>
            @endforeach
            @for ($i = $compareProducts->count(); $i < \App\Support\Compare::MAX; $i++)
                <span class="compare-bar-item compare-bar-empty">جای خالی</span>
            @endfor
        </div>
        <a class="btn btn-primary" href="{{ route('compare.index') }}">مشاهده‌ی مقایسه</a>
        <form action="{{ route('compare.clear') }}" method="post">
            @csrf
            <button type="submit" class="btn btn-ghost">پاک کردن</button>
        </form>
    </div>
@endif
