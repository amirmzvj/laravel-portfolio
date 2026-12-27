@extends('layouts.app')

@section('title', 'مشاوران | آریا استیت')

@section('content')
<section class="page-hero">
    <div class="container">
        <span class="section-eyebrow">تیم آریا</span>
        <h1>مشاورانی که بازار را می‌شناسند</h1>
        <p>هر مشاور آریا روی چند محله تخصص دارد؛ یعنی قیمت واقعی و فایل‌های پنهان بازار را می‌شناسد.</p>
    </div>
</section>

<section class="section section-tight">
    <div class="container">
        <div class="agents-grid agents-grid-large">
            @foreach ($agents as $agent)
                <article class="agent-card reveal">
                    <img src="{{ $agent->avatar }}" alt="{{ $agent->name }}" loading="lazy">
                    <h3>{{ $agent->name }}</h3>
                    <p>{{ $agent->bio }}</p>
                    <div class="agent-stats">
                        <div><strong>{{ \App\Support\Fa::number($agent->deals_count) }}</strong><span>معامله موفق</span></div>
                        <div><strong>{{ \App\Support\Fa::number($agent->properties_count) }}</strong><span>فایل فعال</span></div>
                    </div>
                    <div class="agent-card-meta">
                        <a href="tel:{{ $agent->phone }}">{{ \App\Support\Fa::digits($agent->phone) }}</a>
                        @if ($agent->email)
                            <a href="mailto:{{ $agent->email }}">{{ $agent->email }}</a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="cta-band">
    <div class="container cta-inner reveal">
        <div>
            <h2>نمی‌دانید از کجا شروع کنید؟</h2>
            <p>یک گفت‌وگوی کوتاه با مشاور، مسیر خرید یا فروش شما را روشن می‌کند.</p>
        </div>
        <a href="{{ route('contact') }}" class="btn btn-gold btn-lg">درخواست مشاوره</a>
    </div>
</section>
@endsection
