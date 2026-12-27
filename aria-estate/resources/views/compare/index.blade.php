@extends('layouts.app')

@section('title', 'مقایسه ملک‌ها | آریا استیت')

@section('content')
<section class="page-hero">
    <div class="container">
        <span class="section-eyebrow">مقایسه</span>
        <h1>مقایسه ملک‌ها کنار هم</h1>
        <p>بهترین مقدار هر ردیف با رنگ طلایی مشخص شده است تا تصمیم‌گیری ساده‌تر شود.</p>
    </div>
</section>

<section class="section section-tight">
    <div class="container">
        @if ($properties->isEmpty())
            <div class="empty-state reveal">
                <div class="empty-icon">⚖</div>
                <h2>هنوز ملکی برای مقایسه انتخاب نشده</h2>
                <p>از دکمه‌ی «مقایسه» روی کارت هر ملک استفاده کنید؛ حداکثر سه ملک را می‌توانید کنار هم بگذارید.</p>
                <a href="{{ route('properties.index') }}" class="btn btn-gold">مشاهده املاک</a>
            </div>
        @else
            @php
                $fa = \App\Support\Fa::class;
                // Each row: label, display values, raw numeric values, best direction (min|max|null)
                $rows = [
                    ['نوع معامله', $properties->map(fn ($p) => $p->transactionLabel())->all(), null, null],
                    ['نوع ملک', $properties->map(fn ($p) => $p->typeLabel())->all(), null, null],
                    ['محله', $properties->map(fn ($p) => $p->city . '، ' . $p->neighborhood)->all(), null, null],
                    ['قیمت', $properties->map(fn ($p) => $p->priceLabel() . ($p->rentLabel() ? ' + ' . $p->rentLabel() : ''))->all(),
                        $properties->map(fn ($p) => $p->transaction === 'sale' ? $p->price : $p->mortgage)->all(), 'min'],
                    ['متراژ', $properties->map(fn ($p) => $fa::number($p->area) . ' متر')->all(),
                        $properties->map(fn ($p) => $p->area)->all(), 'max'],
                    ['قیمت هر متر', $properties->map(fn ($p) => $p->pricePerMeter() ? $fa::moneyShort($p->pricePerMeter()) : '—')->all(),
                        $properties->map(fn ($p) => $p->pricePerMeter())->all(), 'min'],
                    ['اتاق خواب', $properties->map(fn ($p) => $fa::digits($p->rooms))->all(),
                        $properties->map(fn ($p) => $p->rooms)->all(), 'max'],
                    ['حمام', $properties->map(fn ($p) => $fa::digits($p->bathrooms))->all(),
                        $properties->map(fn ($p) => $p->bathrooms)->all(), 'max'],
                    ['طبقه', $properties->map(fn ($p) => $p->floor ? $fa::digits($p->floor) : '—')->all(),
                        $properties->map(fn ($p) => $p->floor)->all(), 'max'],
                    ['سال ساخت', $properties->map(fn ($p) => $p->year_built ? $fa::digits($p->year_built) : '—')->all(),
                        $properties->map(fn ($p) => $p->year_built)->all(), 'max'],
                ];
                foreach (['پارکینگ', 'آسانسور', 'انباری', 'بالکن'] as $feature) {
                    $rows[] = [$feature,
                        $properties->map(fn ($p) => $p->features()[$feature] ? '✓ دارد' : '— ندارد')->all(),
                        $properties->map(fn ($p) => $p->features()[$feature] ? 1 : 0)->all(), 'max'];
                }
            @endphp

            <div class="compare-wrap reveal">
                <table class="compare-table">
                    <thead>
                        <tr>
                            <th class="compare-label"></th>
                            @foreach ($properties as $property)
                                <th>
                                    <a href="{{ route('properties.show', $property) }}" class="compare-head">
                                        <img src="{{ $property->image }}" alt="{{ $property->title }}">
                                        <span>{{ $property->title }}</span>
                                    </a>
                                    <form method="POST" action="{{ route('compare.toggle', $property) }}">
                                        @csrf
                                        <button type="submit" class="compare-remove">حذف از مقایسه ×</button>
                                    </form>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as [$label, $display, $raw, $direction])
                            @php
                                $best = null;
                                if ($direction && $properties->count() > 1) {
                                    $nums = array_filter($raw, fn ($v) => $v !== null);
                                    if (count($nums) > 1 && count(array_unique($nums)) > 1) {
                                        $best = $direction === 'min' ? min($nums) : max($nums);
                                    }
                                }
                            @endphp
                            <tr>
                                <th class="compare-label">{{ $label }}</th>
                                @foreach ($display as $i => $value)
                                    <td class="{{ $best !== null && ($raw[$i] ?? null) === $best ? 'compare-best' : '' }}">
                                        {{ $value }}
                                        @if ($best !== null && ($raw[$i] ?? null) === $best)
                                            <span class="compare-best-tag">بهترین</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr>
                            <th class="compare-label"></th>
                            @foreach ($properties as $property)
                                <td>
                                    <a href="{{ route('properties.show', $property) }}" class="btn btn-gold btn-sm">مشاهده جزئیات</a>
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="compare-footer reveal">
                @if ($properties->count() < \App\Support\Selection::COMPARE_MAX)
                    <a href="{{ route('properties.index') }}" class="btn btn-outline">افزودن ملک دیگر</a>
                @endif
                <form method="POST" action="{{ route('compare.clear') }}">
                    @csrf
                    <button type="submit" class="btn btn-ghost">پاک کردن فهرست مقایسه</button>
                </form>
            </div>
        @endif
    </div>
</section>
@endsection
