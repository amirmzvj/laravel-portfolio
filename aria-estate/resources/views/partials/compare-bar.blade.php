@php $compareItems = \App\Support\Selection::compareProperties(); @endphp
@if ($compareItems->isNotEmpty() && ! request()->routeIs('compare.index'))
    <div class="compare-bar" role="region" aria-label="فهرست مقایسه">
        <div class="compare-bar-items">
            @foreach ($compareItems as $item)
                <span class="compare-bar-item">
                    <img src="{{ $item->image }}" alt="">
                    <span>{{ \Illuminate\Support\Str::limit($item->title, 26) }}</span>
                    <form method="POST" action="{{ route('compare.toggle', $item) }}">
                        @csrf
                        <button type="submit" aria-label="حذف از مقایسه">×</button>
                    </form>
                </span>
            @endforeach
            @for ($i = $compareItems->count(); $i < \App\Support\Selection::COMPARE_MAX; $i++)
                <span class="compare-bar-slot">جای خالی</span>
            @endfor
        </div>
        <div class="compare-bar-actions">
            <form method="POST" action="{{ route('compare.clear') }}">
                @csrf
                <button type="submit" class="btn btn-ghost btn-sm">پاک کردن</button>
            </form>
            <a href="{{ route('compare.index') }}" class="btn btn-gold btn-sm">
                مقایسه ({{ \App\Support\Fa::digits($compareItems->count()) }})
            </a>
        </div>
    </div>
@endif
