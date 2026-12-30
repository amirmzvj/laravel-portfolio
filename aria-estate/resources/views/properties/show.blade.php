@extends('layouts.app')

@section('title', $property->title . ' | آریا استیت')
@section('description', \Illuminate\Support\Str::limit($property->description, 150))
@section('og_image', asset(ltrim($property->image ?? '', '/')))

@section('content')
<section class="section section-tight property-detail">
    <div class="container">
        <nav class="breadcrumb reveal">
            <a href="{{ route('home') }}">خانه</a> <span>/</span>
            <a href="{{ route('properties.index') }}">املاک</a> <span>/</span>
            <span>{{ $property->neighborhood }}</span>
        </nav>

        <div class="detail-head reveal">
            <div>
                <div class="property-meta-top">
                    <span class="badge badge-{{ $property->transaction }} badge-inline">{{ $property->transactionLabel() }}</span>
                    <span>{{ $property->typeLabel() }}</span>
                    <span class="dot"></span>
                    <span>{{ $property->address }}</span>
                </div>
                <h1>{{ $property->title }}</h1>
            </div>
            <div class="detail-price">
                <strong>{{ $property->priceLabel() }}</strong>
                @if ($property->rentLabel())
                    <span>{{ $property->rentLabel() }}</span>
                @elseif ($property->pricePerMeter())
                    <span>هر متر {{ \App\Support\Fa::moneyShort($property->pricePerMeter()) }}</span>
                @endif
                @if ($signal = $property->neighborhoodPriceSignal())
                    <span class="price-signal is-{{ $signal['tone'] }} price-signal-lg">
                        {{ $signal['tone'] === 'below' ? '↓' : ($signal['tone'] === 'above' ? '↑' : '≈') }} {{ $signal['label'] }}
                        <small>(میانگین هر متر {{ $signal['scope'] }}: {{ \App\Support\Fa::moneyShort($signal['avg_per_meter']) }})</small>
                    </span>
                @endif
                <div class="detail-actions">
                    @php
                        $isFavorite = \App\Support\Selection::isFavorite($property);
                        $inCompare = \App\Support\Selection::inCompare($property);
                    @endphp
                    <form method="POST" action="{{ route('favorites.toggle', $property) }}">
                        @csrf
                        <button type="submit" class="detail-action-btn {{ $isFavorite ? 'active' : '' }}" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}">
                            {{ $isFavorite ? '♥ در علاقه‌مندی‌ها' : '♡ افزودن به علاقه‌مندی‌ها' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('compare.toggle', $property) }}">
                        @csrf
                        <button type="submit" class="detail-action-btn {{ $inCompare ? 'active' : '' }}" aria-pressed="{{ $inCompare ? 'true' : 'false' }}">
                            {{ $inCompare ? '✓ در فهرست مقایسه' : '⚖ افزودن به مقایسه' }}
                        </button>
                    </form>
                    <button type="button" class="detail-action-btn" id="copyLinkBtn" data-url="{{ route('properties.show', $property) }}">⧉ کپی لینک</button>
                    @php
                        $shareText = $property->title . ' | ' . $property->priceLabel();
                        $shareUrl = route('properties.show', $property);
                    @endphp
                    <a class="detail-action-btn share-btn" target="_blank" rel="noopener"
                       href="https://t.me/share/url?url={{ urlencode($shareUrl) }}&text={{ urlencode($shareText) }}">اشتراک در تلگرام</a>
                    <a class="detail-action-btn share-btn" target="_blank" rel="noopener"
                       href="https://wa.me/?text={{ urlencode($shareText . ' ' . $shareUrl) }}">اشتراک در واتساپ</a>
                    <button type="button" class="detail-action-btn" id="printBrochureBtn">⎙ چاپ بروشور</button>
                </div>
            </div>
        </div>

        <div class="detail-layout">
            <div class="detail-main">
                <div class="gallery reveal">
                    <div class="gallery-main" id="galleryMainWrap" role="button" tabindex="0" title="برای مشاهده تمام‌صفحه کلیک کنید">
                        <img id="galleryMain" src="{{ $property->images()[0] ?? '' }}" alt="{{ $property->title }}">
                        <span class="gallery-zoom">⛶ تمام‌صفحه</span>
                    </div>
                    @if (count($property->images()) > 1)
                        <div class="gallery-thumbs">
                            @foreach ($property->images() as $index => $image)
                                <button type="button" class="gallery-thumb {{ $index === 0 ? 'active' : '' }}" data-src="{{ $image }}" aria-label="عکس {{ \App\Support\Fa::digits($index + 1) }}">
                                    <img src="{{ $image }}" alt="" loading="lazy">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="detail-card reveal">
                    <h2>مشخصات ملک</h2>
                    <dl class="spec-grid">
                        <div><dt>متراژ</dt><dd>{{ \App\Support\Fa::number($property->area) }} متر</dd></div>
                        <div><dt>اتاق خواب</dt><dd>{{ \App\Support\Fa::digits($property->rooms) }}</dd></div>
                        <div><dt>حمام</dt><dd>{{ \App\Support\Fa::digits($property->bathrooms) }}</dd></div>
                        <div><dt>طبقه</dt><dd>{{ $property->floor ? \App\Support\Fa::digits($property->floor) : '—' }}</dd></div>
                        <div><dt>سال ساخت</dt><dd>{{ $property->year_built ? \App\Support\Fa::digits($property->year_built) : '—' }}</dd></div>
                        <div><dt>وضعیت</dt><dd>{{ $property->statusLabel() }}</dd></div>
                        @if ($property->transaction === 'sale')
                            <div><dt>قیمت کل</dt><dd>{{ \App\Support\Fa::money($property->price) }}</dd></div>
                        @else
                            <div><dt>رهن</dt><dd>{{ \App\Support\Fa::money($property->mortgage) }}</dd></div>
                            <div><dt>اجاره ماهانه</dt><dd>{{ \App\Support\Fa::money($property->rent) }}</dd></div>
                        @endif
                    </dl>

                    <h3>امکانات</h3>
                    <ul class="feature-list">
                        @foreach ($property->features() as $label => $available)
                            <li class="{{ $available ? 'yes' : 'no' }}">{{ $available ? '✓' : '—' }} {{ $label }}</li>
                        @endforeach
                    </ul>

                    <h3>توضیحات</h3>
                    <p class="detail-description">{{ $property->description }}</p>
                </div>

                @if ($property->transaction === 'sale')
                    <div class="detail-card calculator reveal" id="loanCalculator" data-price="{{ $property->price }}">
                        <h2>ماشین‌حساب اقساط</h2>
                        <p class="calculator-lead">پیش‌پرداخت، مدت بازپرداخت و نرخ سود را تنظیم کنید تا قسط ماهانه به‌صورت زنده محاسبه شود.</p>

                        <div class="calc-field">
                            <label for="calcDownPercent">پیش‌پرداخت <span id="calcDownPercentLabel"></span></label>
                            <input type="range" id="calcDownPercent" min="10" max="90" step="5" value="40">
                            <div class="calc-field-value" id="calcDownAmount"></div>
                        </div>

                        <div class="calc-field">
                            <label for="calcTerm">مدت بازپرداخت <span id="calcTermLabel"></span></label>
                            <input type="range" id="calcTerm" min="12" max="240" step="12" value="120">
                            <div class="calc-field-value" id="calcTermValue"></div>
                        </div>

                        <div class="calc-field">
                            <label for="calcRate">نرخ سود سالانه <span id="calcRateLabel"></span></label>
                            <input type="range" id="calcRate" min="0" max="30" step="0.5" value="18">
                            <div class="calc-field-value" id="calcRateValue"></div>
                        </div>

                        <div class="calc-results">
                            <div class="calc-result-main">
                                <span>قسط ماهانه</span>
                                <strong id="calcMonthly">—</strong>
                            </div>
                            <dl class="calc-result-grid">
                                <div><dt>مبلغ وام</dt><dd id="calcLoan">—</dd></div>
                                <div><dt>مجموع پرداختی</dt><dd id="calcTotal">—</dd></div>
                                <div><dt>مجموع سود</dt><dd id="calcInterest">—</dd></div>
                            </dl>
                        </div>
                        <p class="calculator-note">محاسبه تقریبی است و شرایط نهایی وام به بانک و اعتبارسنجی شما بستگی دارد.</p>
                    </div>
                @endif
            </div>

            <aside class="detail-sidebar">
                @if ($property->agent)
                    <div class="agent-box reveal">
                        <img src="{{ $property->agent->avatar }}" alt="{{ $property->agent->name }}">
                        <h3>{{ $property->agent->name }}</h3>
                        <p>{{ $property->agent->bio }}</p>
                        <a href="tel:{{ $property->agent->phone }}" class="btn btn-outline btn-block">تماس: {{ \App\Support\Fa::digits($property->agent->phone) }}</a>
                    </div>
                @endif

                <div class="inquiry-box reveal" id="visit">
                    <h3>رزرو بازدید</h3>
                    <p>روز و ساعت دلخواهتان در ۷ روز آینده را انتخاب کنید؛ مشاور برای تأیید نهایی تماس می‌گیرد.</p>

                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif

                    <form method="POST" action="{{ route('properties.inquiry', $property) }}">
                        @csrf
                        <label>نام و نام خانوادگی
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="مثلاً علی رضایی">
                        </label>
                        @error('name')<span class="field-error">{{ $message }}</span>@enderror

                        <label>شماره موبایل
                            <input type="tel" name="phone" value="{{ old('phone') }}" required placeholder="09123456789" dir="ltr" class="ltr-input">
                        </label>
                        @error('phone')<span class="field-error">{{ $message }}</span>@enderror

                        <label>تاریخ بازدید
                            <select name="visit_date" required>
                                <option value="">انتخاب روز…</option>
                                @foreach ($visitDates as $date)
                                    <option value="{{ $date->toDateString() }}" @selected(old('visit_date') === $date->toDateString())>
                                        {{ \App\Support\Fa::jalaliDate($date) }}{{ $date->isToday() ? ' (امروز)' : ($date->isTomorrow() ? ' (فردا)' : '') }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        @error('visit_date')<span class="field-error">{{ $message }}</span>@enderror

                        <label>ساعت بازدید
                            <select name="visit_time" required>
                                <option value="">انتخاب ساعت…</option>
                                @foreach (\App\Models\Inquiry::VISIT_TIMES as $value => $label)
                                    <option value="{{ $value }}" @selected(old('visit_time') === $value)>ساعت {{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        @error('visit_time')<span class="field-error">{{ $message }}</span>@enderror

                        <label>پیام شما (اختیاری)
                            <textarea name="message" rows="3" placeholder="سؤالی درباره این ملک دارید؟">{{ old('message') }}</textarea>
                        </label>

                        <button type="submit" class="btn btn-gold btn-block">ثبت درخواست بازدید</button>
                    </form>
                </div>
            </aside>
        </div>

        <div class="lightbox" id="lightbox" hidden role="dialog" aria-modal="true" aria-label="گالری تمام‌صفحه">
            <button type="button" class="lightbox-close" id="lightboxClose" aria-label="بستن">×</button>
            <button type="button" class="lightbox-nav lightbox-prev" id="lightboxPrev" aria-label="عکس قبلی">›</button>
            <figure class="lightbox-figure">
                <img id="lightboxImg" src="" alt="{{ $property->title }}">
                <figcaption id="lightboxCounter"></figcaption>
            </figure>
            <button type="button" class="lightbox-nav lightbox-next" id="lightboxNext" aria-label="عکس بعدی">‹</button>
            <button type="button" class="lightbox-play" id="lightboxPlay" aria-pressed="false"
                    aria-label="پخش اسلایدشو" title="پخش / توقف اسلایدشو">▶ اسلایدشو</button>
        </div>

        @include('partials.recently-viewed')

        {{-- Print-only brochure --}}
        <article class="print-brochure" aria-hidden="true">
            <header class="brochure-head">
                <span class="brochure-brand">آریا استیت | ARIA ESTATE</span>
                <span>{{ $property->transactionLabel() }} · {{ $property->typeLabel() }}</span>
            </header>
            @if ($property->images())
                <img class="brochure-img" src="{{ $property->images()[0] }}" alt="{{ $property->title }}">
            @endif
            <h1>{{ $property->title }}</h1>
            <p class="brochure-address">{{ $property->address }}</p>
            <p class="brochure-price">{{ $property->priceLabel() }}@if ($property->rentLabel()) · {{ $property->rentLabel() }}@endif</p>
            <dl class="brochure-specs">
                <div><dt>متراژ</dt><dd>{{ \App\Support\Fa::number($property->area) }} متر</dd></div>
                <div><dt>اتاق خواب</dt><dd>{{ \App\Support\Fa::digits($property->rooms) }}</dd></div>
                <div><dt>حمام</dt><dd>{{ \App\Support\Fa::digits($property->bathrooms) }}</dd></div>
                <div><dt>طبقه</dt><dd>{{ $property->floor ? \App\Support\Fa::digits($property->floor) : '—' }}</dd></div>
                <div><dt>سال ساخت</dt><dd>{{ $property->year_built ? \App\Support\Fa::digits($property->year_built) : '—' }}</dd></div>
                @if ($property->pricePerMeter())
                    <div><dt>قیمت هر متر</dt><dd>{{ \App\Support\Fa::money($property->pricePerMeter()) }}</dd></div>
                @endif
            </dl>
            <ul class="brochure-features">
                @foreach ($property->features() as $label => $available)
                    <li>{{ $available ? '✓' : '—' }} {{ $label }}</li>
                @endforeach
            </ul>
            <p class="brochure-desc">{{ $property->description }}</p>
            @if ($property->agent)
                <footer class="brochure-agent">
                    <strong>مشاور شما: {{ $property->agent->name }}</strong>
                    <span>تماس: {{ \App\Support\Fa::digits($property->agent->phone) }}</span>
                    <span>{{ route('properties.show', $property) }}</span>
                </footer>
            @endif
        </article>

        @if ($similar->isNotEmpty())
            <div class="section-head reveal similar-head">
                <span class="section-eyebrow">پیشنهاد آریا</span>
                <h2>ملک‌های مشابه</h2>
            </div>
            <div class="property-grid">
                @foreach ($similar as $item)
                    @include('partials.property-card', ['property' => $item])
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
